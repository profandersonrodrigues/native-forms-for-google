// Native Forms for Google 0.1.0-beta.3. Configure somente as propriedades do script.
const CAST = new Map([
  ['TEXT', 'asTextItem'], ['PARAGRAPH_TEXT', 'asParagraphTextItem'],
  ['MULTIPLE_CHOICE', 'asMultipleChoiceItem'], ['CHECKBOX', 'asCheckboxItem'],
  ['LIST', 'asListItem'], ['SCALE', 'asScaleItem']
]);

function hex_(bytes) {
  return bytes.map(b => (b & 255).toString(16).padStart(2, '0')).join('');
}

function mac_(text, key) {
  return hex_(Utilities.computeHmacSha256Signature(text, key, Utilities.Charset.UTF_8));
}

function equal_(a, b) {
  if (typeof a !== 'string' || a.length !== b.length) return false;
  let diff = 0;
  for (let i = 0; i < b.length; i++) diff |= a.charCodeAt(i) ^ b.charCodeAt(i);
  return diff === 0;
}

function json_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

// A lista explícita substitui a propriedade singular da versão anterior.
function allowedForms_(props) {
  const list = props.getProperty('NFG_FORM_IDS');
  const ids = (list == null ? props.getProperty('NFG_FORM_ID') || '' : list)
    .split(/[,;\s]+/).filter(Boolean);
  return ids.length && ids.every(id => /^[A-Za-z0-9_-]{10,200}$/.test(id)) ? [...new Set(ids)] : [];
}

// Execute manualmente no editor uma vez para autorizar o acesso. Não grava respostas.
function verificarConfiguracao() {
  const props = PropertiesService.getScriptProperties();
  if (!/^[A-Za-z0-9_-]{43,128}$/.test(props.getProperty('NFG_SECRET') || '')) {
    throw new Error('Verifique NFG_SECRET.');
  }
  const ids = allowedForms_(props);
  if (!ids.length) throw new Error('Verifique NFG_FORM_IDS.');
  ids.forEach(id => FormApp.openById(id).getItems());
  return ids.length;
}

function doPost(e) {
  const denied = () => json_({error: 'denied'});
  try {
    if (!e || !e.postData || e.postData.contents.length > 512000) return denied();
    const envelope = JSON.parse(e.postData.contents);
    const props = PropertiesService.getScriptProperties();
    const key = props.getProperty('NFG_SECRET');
    if (!/^[A-Za-z0-9_-]{43,128}$/.test(key || '') || typeof envelope.body !== 'string' ||
        !equal_(envelope.mac, mac_('request:' + envelope.body, key))) return denied();
    const req = JSON.parse(envelope.body);
    if (!req.form || !allowedForms_(props).includes(req.form) ||
        !['ping', 'import', 'test', 'submit', 'verify'].includes(req.action) || !Number.isInteger(req.time) ||
        Math.abs(Date.now() / 1000 - req.time) > 180 || !/^[a-f0-9]{32}$/.test(req.nonce)) return denied();

    let result;
    const lock = LockService.getScriptLock();
    if (!lock.tryLock(3000)) {
      result = {error: 'busy'};
    } else {
      try {
        const cache = CacheService.getScriptCache();
        if (cache.get(req.nonce)) return denied();
        cache.put(req.nonce, '1', 370);
      } finally {
        lock.releaseLock();
      }
      try {
        result = run_(req, props);
      } catch (_) {
        result = {error: ['test','submit'].includes(req.action) ? 'uncertain' : 'access'};
      }
    }
    const body = JSON.stringify({nonce: req.nonce, action: req.action, form: req.form, result});
    return json_({body, mac: mac_('response:' + body, key)});
  } catch (_) {
    return denied();
  }
}

// Um salto de seção pertence à página que termina na quebra.
function destination_(source, choice, pages) {
  const type = source.getPageNavigationType();
  if (type == null) return choice ? null : 'CONTINUE';
  const name = String(type);
  if (['CONTINUE', 'SUBMIT', 'RESTART'].includes(name)) return name;
  if (name !== 'GO_TO_PAGE') return 'INVALID';
  const target = choice ? source.getGotoPage() : source.getGoToPage();
  return target && pages.has(target.getId()) ? pages.get(target.getId()) : 'INVALID';
}

function inspect_(form) {
  const items = [];
  const unsupported = [];
  const fields = [];
  const rawItems = form.getItems();
  const sections = [{id: 'start', title: form.getTitle() || '',
    description: form.getDescription() || '', next: 'SUBMIT'}];
  const pages = new Map();
  const types = rawItems.map(raw => String(raw.getType()));
  for (const [index,raw] of rawItems.entries()) {
    if (types[index] === 'PAGE_BREAK') {
      const page = raw.asPageBreakItem();
      const pageId = page.getId();
      pages.set(pageId, sections.length);
      sections.push({id: String(pageId), title: page.getTitle() || '',
        description: page.getHelpText() || '', next: 'SUBMIT'});
    }
  }
  let section = 0;
  rawItems.forEach((raw, index) => {
    const type = types[index];
    const title = raw.getTitle() || '';
    const reject = reason => unsupported.push({position: index + 1, title, type, reason});
    if (type === 'PAGE_BREAK') {
      const next = destination_(raw.asPageBreakItem(), false, pages);
      sections[section++].next = next;
      if (next === 'INVALID') reject('destino inexistente');
      return;
    }
    if (!CAST.has(type)) return reject('tipo');
    const item = raw[CAST.get(type)]();
    const q = {id: String(raw.getId()), type, title, help: item.getHelpText() || '',
      required: item.isRequired(), choices: [], section, routes: []};
    if (['MULTIPLE_CHOICE', 'LIST', 'CHECKBOX'].includes(type)) {
      if (type !== 'LIST' && item.hasOtherOption()) return reject('Outro');
      const options = item.getChoices();
      if (type !== 'CHECKBOX') {
        const routes = options.map(c => destination_(c, true, pages));
        if (routes.includes('INVALID')) return reject('destino inexistente');
        if (routes.some(r => r !== null)) q.routes = routes;
      }
      q.choices = options.map(c => c.getValue());
      if (!q.choices.length || new Set(q.choices).size !== q.choices.length) return reject('alternativas');
    }
    if (type === 'SCALE') {
      q.min = item.getLowerBound();
      q.max = item.getUpperBound();
      q.low = item.getLeftLabel() || '';
      q.high = item.getRightLabel() || '';
    }
    fields.push(item);
    items.push(q);
  });
  const schema = {title: sections[0].title, description: sections[0].description, items, sections};
  schema.revision = digest_(schema);
  return {schema, fields, unsupported};
}

function digest_(value) {
  return hex_(Utilities.computeDigest(Utilities.DigestAlgorithm.SHA_256,
    JSON.stringify(value), Utilities.Charset.UTF_8));
}

// Recalcula o percurso no Google, inclusive quando a solicitação já veio assinada.
function validPublic_(q, value) {
  if (value === null) return !q.required;
  switch (q.type) {
    case 'TEXT':
    case 'PARAGRAPH_TEXT':
      return typeof value === 'string' && value.trim().length > 0 &&
        value.length <= (q.type === 'TEXT' ? 2000 : 20000);
    case 'CHECKBOX':
      return Array.isArray(value) && value.length > 0 &&
        new Set(value).size === value.length && value.every(v => q.choices.includes(v));
    case 'LIST':
    case 'MULTIPLE_CHOICE':
      return q.choices.includes(value);
    case 'SCALE':
      return Number.isInteger(value) && value >= q.min && value <= q.max;
    default:
      return false;
  }
}

function path_(schema, answers, publicMode = false) {
  const {items, sections} = schema;
  if (!Array.isArray(answers) || answers.length !== items.length) return {error: 'invalid'};
  const visited = new Set();
  const active = [];
  let page = 0;
  while (page !== 'SUBMIT') {
    if (visited.has(page)) return {error: 'cycle'};
    if (!sections[page]) return {error: 'invalid'};
    visited.add(page);
    let next = sections[page].next;
    for (let i = 0; i < items.length; i++) {
      const q = items[i];
      if (q.section !== page) continue;
      const value = answers[i];
      if (publicMode) {
        if (!validPublic_(q, value)) return {error: 'invalid'};
        if (value === null) continue;
      }
      if (q.routes.length) {
        const option = q.choices.indexOf(value);
        if (option < 0) return {error: 'invalid'};
        if (q.routes[option] !== null) next = q.routes[option];
      } else if (!publicMode && JSON.stringify(value) !== JSON.stringify(sample_(q))) {
        return {error: 'invalid'};
      }
      active.push(i);
    }
    if (page === sections.length - 1) break;
    page = next === 'CONTINUE' ? page + 1 : next === 'RESTART' ? 0 : next;
  }
  if (items.some((q, i) => !visited.has(q.section) && answers[i] !== null)) return {error: 'invalid'};
  return {active, pages: Array.from(visited)};
}

function sample_(q) {
  if (q.type === 'SCALE') return q.min;
  if (q.type === 'CHECKBOX') return [q.choices[0]];
  return q.choices.length ? q.choices[0] : 'TESTE NFG';
}

// A reserva de visitantes é temporária e não guarda o conteúdo dos campos.
function clean_(props) {
  const now = Date.now();
  if (Number(props.getProperty('nfg.clean') || 0) > now) return;
  const all = props.getProperties();
  for (const key of Object.keys(all)) {
    if (key.startsWith('nfg.public.') && JSON.parse(all[key]).expires < now) props.deleteProperty(key);
  }
  props.setProperty('nfg.clean', String(now + 3600000));
}

function run_(req, props) {
  const publicMode = req.action === 'submit' || req.action === 'verify';
  if (publicMode) {
    if (props.getProperty('NFG_ALLOW_PUBLIC') !== 'YES') return {error:'disabled'};
    if (typeof req.operation !== 'string' || !/^[a-f0-9]{32}$/.test(req.operation)) return {error:'invalid'};
  }
  // A assinatura vincula o recibo à revisão e aos mesmos valores da operação.
  const sampleHash = publicMode ? digest_([req.form, req.revision, req.answers]) : '';
  const legacy = 'nfg.public.' + req.operation;
  const slot = publicMode ? 'nfg.public.' + digest_([req.form, req.operation]) :
    'nfg.test.' + digest_([req.form, req.revision, req.answers]);
  const signature = publicMode ? mac_(sampleHash, props.getProperty('NFG_SECRET')) : '';
  if (publicMode) {
    const stored = props.getProperty(slot) || props.getProperty(legacy);
    if (stored) {
      const record = JSON.parse(stored);
      if (record.signature !== signature) return {error:'conflict'};
      if (!record.id || record.id === 'pending') return {error:'uncertain'};
      return confirmReceipt_(FormApp.openById(req.form), req, record.id, true);
    }
    // A consulta nunca alcança createResponse ou submit.
    if (req.action === 'verify') return {error:'uncertain'};
  }
  const form = FormApp.openById(req.form);
  if (req.action === 'ping') return {connected: form.getId() === req.form, version:'0.1.0-beta.3'};
  const {schema, fields, unsupported} = inspect_(form);
  if (unsupported.length) return {error: 'unsupported', unsupported};
  if (!fields.length || fields.length > 300 || form.isQuiz() || form.collectsEmail() ||
      form.hasLimitOneResponsePerUser() || form.getShuffleQuestions()) return {error: 'settings'};
  if (req.action === 'import') return {schema};
  if (req.revision !== schema.revision) return {error: 'changed'};
  const path = path_(schema, req.answers, publicMode);
  if (path.error) return path;
  if (!path.active.length) return {error: 'empty'};

  // A segunda leitura sob bloqueio protege contra envios simultâneos.
  const persist = id => props.setProperty(slot, publicMode ?
    JSON.stringify({id, signature, expires: Date.now() + 48*3600000}) : id);
  const lock = LockService.getScriptLock();
  let id, draft;
  const canWrite = (publicMode || props.getProperty('NFG_ALLOW_TEST') === 'YES') &&
    form.isAcceptingResponses() &&
    (!form.supportsAdvancedResponderPermissions() || form.isPublished());
  if (canWrite) {
    draft = form.createResponse();
    path.active.forEach(i => draft.withItemResponse(fields[i].createResponse(req.answers[i])));
  }
  // Apenas a reserva é serializada. Chamadas ao Forms ficam fora do bloqueio global.
  if (!lock.tryLock(3000)) return {error:'busy'};
  try {
    if (publicMode) clean_(props);
    const stored = props.getProperty(slot) || (publicMode && props.getProperty(legacy));
    const record = publicMode && stored ? JSON.parse(stored) : null;
    if (record && record.signature !== signature) return {error:'conflict'};
    id = record ? record.id : stored;
    if (id === 'pending') return {error:'uncertain'};
    if (!id) {
      if (!publicMode && props.getProperty('NFG_ALLOW_TEST') !== 'YES') return {error:'disabled'};
      if (!canWrite) return {error:'closed'};
      persist('pending');
    }
  } finally {
    lock.releaseLock();
  }
  const reused = !!id;
  if (!id) {
    id = draft.submit().getId();
    if (!id) return {error: 'uncertain'};
    persist(id);
  }
  return confirmReceipt_(form, req, id, reused);
}

function confirmReceipt_(form, req, id, reused) {
  const saved = form.getResponse(id);
  if (!saved || saved.getId() !== id || !saved.getTimestamp()) return {error: 'uncertain'};
  const result = {confirmed: true, revision: req.revision, id, reused};
  if (req.action !== "test") result.operation = req.operation;
  return result;
}
