// Serviços descartáveis. Executa o Code.gs sem rede nem acesso a uma conta Google.
import vm from 'node:vm';
import fs from 'node:fs';
import crypto from 'node:crypto';
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';

const hash = s => crypto.createHash('sha256').update(s).digest();
const mac = (s, key) => crypto.createHmac('sha256', key).update(s).digest();
const key = hash('fixture-local-nfg').toString('hex');
const formId = 'formulario-ficticio';
const props = new Map([['NFG_FORM_ID', formId], ['NFG_SECRET', key], ['NFG_ALLOW_TEST', 'YES']]);
const cache = new Map();
let scenario = '';
let writes = 0;
let inspections = 0;
const saved = new Map();
const types = ['TEXT', 'PARAGRAPH_TEXT', 'CHECKBOX', 'MULTIPLE_CHOICE', 'LIST', 'SCALE'];
function field(type, i) {
  const item = {
    getType: () => type, getId: () => i + 1, getTitle: () => 'Pergunta ' + i,
    getHelpText: () => 'Descrição áçã', isRequired: () => i % 2 === 0,
    hasOtherOption: () => scenario === 'other',
    getChoices: () => ['Ação', 'B'].map(value => ({
      getValue: () => value, getPageNavigationType: () => null
    })),
    getLowerBound: () => 0, getUpperBound: () => 10,
    getLeftLabel: () => 'Pouco', getRightLabel: () => 'Muito',
    createResponse: value => ({i, value})
  };
  const name = ['Text', 'ParagraphText', 'Checkbox', 'MultipleChoice', 'List', 'Scale'][types.indexOf(type)];
  item['as' + name + 'Item'] = () => item;
  return item;
}
// Mesmas posições e destinos dos dois registros de execução. Textos fictícios.
function sectionsFixture() {
  const p = 'PAGE_BREAK', m = 'MULTIPLE_CHOICE', c = 'CHECKBOX', t = 'TEXT';
  return [p,m,m,p,m,c,p,m,m,m,t,p,m,p,t,t,t,c].map((type, i) => {
    const item = field(type, i);
    item.isRequired = () => true;
    if (type === p) {
      item.asPageBreakItem = () => item;
      item.getPageNavigationType = () => scenario === 'jump' && i === 3 ? 'GO_TO_PAGE' : 'CONTINUE';
      item.getGoToPage = () => ({getId: () => 12});
    }
    if (i === 12) item.getChoices = () => ['Ação', 'B'].map((value, n) => ({
      getValue: () => value, getPageNavigationType: () => n ? 'SUBMIT' : 'GO_TO_PAGE',
      getGotoPage: () => ({getId: () => scenario === 'broken' ? 999 : 14})
    }));
    return item;
  });
}
const form = {
  getItems: () => { inspections++; return ['sections','jump','broken'].includes(scenario) ? sectionsFixture() : (scenario === 'unsupported' ? [...types, 'GRID', 'DATE'] : types).map(field); },
  getTitle: () => '<script>teste</script>', getDescription: () => scenario === 'changed' ? 'Nova' : 'Teste',
  getId: () => formId, isQuiz: () => false, collectsEmail: () => false,
  hasLimitOneResponsePerUser: () => false, getShuffleQuestions: () => false,
  isAcceptingResponses: () => scenario !== 'closed', supportsAdvancedResponderPermissions: () => true,
  isPublished: () => true, getResponse: id => scenario === 'missing' ? null : saved.get(id),
  createResponse() {
    const values = [];
    return {
      withItemResponse: item => values.push(item.value),
      submit() {
        if (scenario === 'sections') {
          const expected = ['Ação','Ação','Ação',['Ação'],'Ação','Ação','Ação','TESTE NFG'];
          if (values[8] === 'B') expected.push('B');
          else expected.push('Ação','TESTE NFG','TESTE NFG','TESTE NFG',['Ação']);
          assert.equal(JSON.stringify(values), JSON.stringify(expected));
        } else assert.equal(JSON.stringify(values), JSON.stringify(['TESTE NFG','TESTE NFG',['Ação'],'Ação','Ação',0]));
        const id = 'receipt-' + (++writes);
        saved.set(id, {getId: () => id, getTimestamp: () => new Date()});
        if (scenario === 'crash') throw Error('falha após gravação');
        return saved.get(id);
      }
    };
  }
};
const ctx = vm.createContext({
  Utilities: {computeDigest: (_, s) => [...hash(s)], computeHmacSha256Signature: (s,k) => [...mac(s,k)],
    Charset: {UTF_8: 1}, DigestAlgorithm: {SHA_256: 1}},
  FormApp: {openById(id) { assert.ok([formId,'segundo-formulario'].includes(id)); return {...form,getId:()=>id}; }},
  PropertiesService: {getScriptProperties: () => ({getProperty: k => props.get(k), setProperty: (k,v) => props.set(k,v), getProperties: () => Object.fromEntries(props), deleteProperty: k => props.delete(k)})},
  CacheService: {getScriptCache: () => ({get: k => cache.get(k), put: (k,v) => cache.set(k,v)})},
  LockService: {getScriptLock: () => ({tryLock: () => scenario !== 'busy', releaseLock() {}})},
  ContentService: {MimeType: {JSON: 1}, createTextOutput: s => ({setMimeType: () => s})}
});
vm.runInContext(fs.readFileSync('google-apps-script/Code.gs','utf8'), ctx);
const post = contents => ctx.doPost({postData: {contents}});
function send(overrides, corrupt = false) {
  const body = JSON.stringify({time: Math.floor(Date.now()/1000), nonce: crypto.randomBytes(16).toString('hex'),
    form: formId, action: 'import', ...overrides});
  const reply = JSON.parse(post(JSON.stringify({body, mac: corrupt ? '' : mac('request:' + body, key).toString('hex')})));
  if (reply.error) return reply;
  assert.equal(reply.mac, mac('response:' + reply.body, key).toString('hex'));
  return JSON.parse(reply.body).result;
}
assert.equal(send({},true).error, 'denied');
assert.equal(send({time: 0}).error, 'denied');
assert.equal(send({form: 'outro'}).error, 'denied');
assert.equal(send({action:'ping'}).version,'0.1.0-beta.3');
const nonce = 'a'.repeat(32);
const {schema} = send({nonce});
assert.equal(send({nonce}).error, 'denied');
assert.deepEqual(schema.items.map(q => q.type), types);
const test = {action: 'test', revision: schema.revision, answers: ['TESTE NFG','TESTE NFG',['Ação'],'Ação','Ação',0]};
assert.equal(send({...test, answers: []}).error, 'invalid');
props.delete('NFG_ALLOW_TEST');
assert.equal(send(test).error, 'disabled');
props.set('NFG_ALLOW_TEST','YES');
for (const mode of ['busy','closed','changed','other']) {
  scenario = mode;
  assert.equal(send(test).error, mode === 'other' ? 'unsupported' : mode);
}
scenario = '';
assert.deepEqual(send(test), {confirmed: true, revision: schema.revision, id: 'receipt-1', reused: false});
assert.equal(send(test).reused, true);
assert.equal(writes,1);
for (const k of props.keys()) if (k.startsWith('nfg.test.')) props.delete(k);
saved.clear();
writes = 0;
scenario = 'crash';
assert.equal(send(test).error, 'uncertain');
scenario = '';
assert.equal(send(test).error, 'uncertain');
assert.equal(writes,1);
console.log('OK · assinatura, prazo, destino, repetição, tipos, amostra, permissões, falha após gravação');
scenario = 'broken';
assert.equal(send({}).error, 'unsupported');
scenario = 'jump';
assert.equal(send({}).schema.sections[1].next,4);
scenario = 'sections';
const branch = send({}).schema;
assert.equal(branch.sections.length,6);
assert.deepEqual(branch.items.map(q => q.section),[1,1,2,2,3,3,3,3,4,5,5,5,5]);
assert.deepEqual(branch.items[8].routes,[5,'SUBMIT']);
const all = branch.items.map(q => ctx.sample_(q));
const early = [...all.slice(0,8),'B',null,null,null,null];
const run = answers => send({action:'test', revision:branch.revision, answers});
assert.equal(run([...early.slice(0,12),['Ação']]).error,'invalid');
assert.equal(run([...all.slice(0,12),null]).error,'invalid');
assert.equal(run(early).confirmed,true);
assert.equal(run(all).confirmed,true);
assert.equal(run(early).reused,true);
assert.equal(run(all).reused,true);
assert.equal(writes,3);
branch.sections[4].next='SUBMIT';
assert.equal(ctx.path_(branch,all).active.length,13);
branch.items[8].routes[0]='RESTART';
assert.equal(ctx.path_(branch,all).error,'cycle');
console.log('OK · seis seções, salto, envio antecipado, 9 e 13 respostas, ciclos e recibos separados');
scenario = 'sections';
const publicRequest = {action:'submit', revision:send({}).schema.revision, operation:'f'.repeat(32), answers:early};
assert.equal(send(publicRequest).error, 'disabled');
props.set('NFG_ALLOW_PUBLIC','YES');
assert.equal(send(publicRequest).confirmed, true);
assert.equal(send(publicRequest).reused, true);
assert.equal(send({...publicRequest,answers:all}).error, 'conflict');
assert.equal(send({...publicRequest,answers:[...early.slice(0,12),['B']]}).error, 'conflict');
assert.equal(send({...publicRequest,operation:'b'.repeat(32)}).reused,false);
assert.equal(writes,5);
console.log('OK · habilitação, validação independente, reenvio e visitantes distintos');
// O provedor grava e o cliente perde a confirmação. A operação continua a mesma.
scenario = '';
const lost = {...test,action:'submit',operation:'1'.repeat(32)};
const before = writes;
const verify = {...lost,action:'verify'};
assert.equal(send(verify).error,'uncertain');
assert.equal(writes,before);
scenario = 'busy';
assert.equal(send(lost).error,'busy');
assert.equal(writes,before);
scenario = 'missing';
assert.equal(send(lost).error,'uncertain');
assert.equal(writes,before+1);
scenario = '';
const inspectedBefore = inspections;
scenario = 'changed';
assert.equal(send(verify).reused,true);
assert.equal(send({...verify,revision:'different'}).error,'conflict');
scenario = '';
assert.equal(send(lost).reused,true);
assert.equal(inspections, inspectedBefore);
assert.equal(writes,before+1);
const interrupted = {...lost,operation:'2'.repeat(32)};
scenario = 'crash';
assert.equal(send(interrupted).error,'uncertain');
scenario = '';
assert.equal(send(interrupted).error,'uncertain');
assert.equal(send({...interrupted,action:'verify'}).error,'uncertain');
assert.equal(writes,before+2);
console.log('OK · consulta sem gravação, pendência e recuperação por recibo');
for (const [key,value] of props) {
  if (key.startsWith('nfg.public.')) {
    assert.deepEqual(Object.keys(JSON.parse(value)).sort(), ['expires','id','signature']);
  }
}
console.log('OK · concorrência simulada, confirmação perdida, reserva pendente e minimização');
assert.equal(send({...publicRequest,form:'segundo-formulario'}).error,'denied');
props.set('NFG_FORM_IDS',formId + ', segundo-formulario');
const other = {...publicRequest, form:'segundo-formulario'};
scenario='sections';
assert.equal(send(other).reused,false);
assert.equal(send(other).reused,true);
assert.equal(send(publicRequest).reused,true);
assert.equal(send({...other,form:'terceiro-formulario'}).error,'denied');
console.log('OK · lista de IDs e operações independentes por formulário');
if (process.argv[2]) {
  // Nova instalação isolada para o teste cruzado PHP e JavaScript.
  for (const k of props.keys()) if (k.startsWith('nfg.test.')) props.delete(k);
  saved.clear();
  writes = 0;
  const child = spawn(process.argv[2], process.argv.slice(3), {stdio: 'inherit'});
  const timer = setInterval(() => {
    if (!fs.existsSync('dist/request.json')) return;
    const request = JSON.parse(fs.readFileSync('dist/request.json'));
    fs.unlinkSync('dist/request.json');
    scenario = request.mode;
    assert.match(request.file, /^[a-f0-9-]{36}\.json$/);
    fs.writeFileSync('dist/result.tmp', post(request.envelope));
    fs.renameSync('dist/result.tmp', 'dist/' + request.file);
  }, 10);
  child.on('exit', code => {
    clearInterval(timer);
    assert.equal(code,0);
    assert.equal(writes,7);
    console.log('OK · três testes administrativos e quatro envios públicos confirmados');
  });
}
