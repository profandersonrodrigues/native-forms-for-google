// Executar após o Playground gerar os dois exemplos de HTML em dist/.
import { JSDOM } from 'jsdom';
import fs from 'node:fs';
import assert from 'node:assert/strict';

async function setup(name) {
  const dom = new JSDOM(fs.readFileSync('dist/' + name + '.html', 'utf8'), {
    runScripts:'outside-only', url:'https://example.org/teste'
  });
  const {window} = dom;
  const form = window.document.querySelector('.nfg-form');
  const next = form.querySelector('button[type=submit]');
  const back = form.querySelector('.nfg-back');
  const current = () => form.querySelector('section:not([hidden])');
  const requests = [];
  window.fetch = async (url, options) => {
    requests.push(JSON.parse(options.body));
    if (requests.length === 1) throw Error('offline');
    return {ok:true, json:async () => ({confirmed:true,message:'Recebido', redirect:''})};
  };
  window.eval(fs.readFileSync('assets/js/form.js','utf8'));
  await new Promise(resolve => setImmediate(resolve));
  window.eval(fs.readFileSync('assets/js/form.js','utf8')); // Segunda execução pelo otimizador.
  assert.ok(!form.hidden);
  assert.ok(form.elements.website.closest(".nfg-trap[hidden]"));
  assert.equal(form.querySelectorAll(".nfg-card > fieldset").length, form.querySelectorAll("fieldset").length);
  assert.ok(back.hidden);
  for (const input of form.querySelectorAll('fieldset input, textarea, select')) {
    assert.ok(input.labels.length > 0);
    for (const id of input.getAttribute('aria-describedby').split(' ')) {
      assert.ok(window.document.getElementById(id));
    }
  }
  function fill(target = form, value = 'TESTE NFG') {
    for (const field of target.querySelectorAll('section:not([hidden]) fieldset')) {
      const control = field.querySelector('input,select,textarea');
      if (control.type === 'radio' || control.type === 'checkbox') control.checked = true;
      else if (control.tagName === 'SELECT') control.selectedIndex = 1;
      else control.value = value;
      control.dispatchEvent(new window.Event('input', {bubbles:true}));
    }
  }
  return {dom, form, next, back, fill, current, requests};
}

for (const variant of ['types','sections']) {
  const {dom, form, next, back, fill, current, requests} = await setup(variant);
  if (variant === 'sections') {
    assert.equal(next.textContent,'Próximo');
    next.click();
  }
  next.click();
  assert.ok(current().querySelector('[aria-invalid=true]'));
  assert.equal(requests.length,0);
  fill();
  if (variant === 'sections') {
    for (let i=0;i<3;i++) { next.click(); fill(); }
    next.click();
    fill();
    assert.equal(next.textContent,'Enviar');
    back.click();
    assert.equal(current().querySelector('input').checked,true);
    current().querySelectorAll('input')[1].click();
    assert.equal(next.textContent,'Enviar');
  }
  function checkPending(count) {
    assert.equal(form.getAttribute('aria-busy'), 'true');
    assert.ok(next.disabled && back.disabled);
    assert.equal(next.textContent, 'Enviando…');
    assert.equal(form.querySelector('[role=status]').textContent, '');
    assert.equal(form.textContent.split('Enviando…').length - 1, 1);
    next.click();
    form.dispatchEvent(new dom.window.Event('submit', {cancelable:true}));
    assert.equal(requests.length, count);
  }
  next.click();
  checkPending(1);
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(next.textContent,'Tentar novamente');
  assert.equal(requests[0].operation.length,32);
  assert.equal(requests[0].website,'');
  if (variant === 'sections') {
    assert.equal(requests[0].answers[8],'B');
    assert.deepEqual(requests[0].answers.slice(9),[null,null,null,null]);
  } else {
    assert.deepEqual(requests[0].answers,['TESTE NFG','TESTE NFG',['Ação'],'Ação','Ação',0]);
    assert.equal(current().querySelector('input').value,'TESTE NFG');
  }
  assert.ok(form.querySelector('[role=status]').textContent);
  next.click();
  checkPending(2);
  await new Promise(resolve => setImmediate(resolve));
  assert.deepEqual(requests[0],requests[1]);
  assert.equal(form.querySelector('[role=status]').textContent,'Recebido');
  assert.equal(current(),null);
  dom.window.close();
  console.log('OK · interface ' + variant);
}

// Simula o agendamento do redirecionamento sem abrir uma página.
for (const redirect of ['/obrigado/', '//example.org', 'https://example.org/']) {
  const {dom, next, fill} = await setup('types');
  let scheduled = false;
  dom.window.fetch = async () => ({ok:true, json:async () => ({confirmed:true,message:'OK',redirect})});
  const original = dom.window.setTimeout.bind(dom.window);
  dom.window.setTimeout = (fn, ms) => {
    if (ms === 1200) { scheduled = true; return 0; }
    return original(fn,ms);
  };
  fill();
  next.click();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(scheduled,redirect === '/obrigado/');
  dom.window.close();
}
console.log('OK · agendamento de redirecionamento local');

// Falha depois de um envio sem confirmação. O visitante não deve recarregar.
for (const code of ['stale','invalid','unavailable']) {
  const {dom, form, next, fill, requests} = await setup('types');
  fill();
  next.click();
  await new Promise(resolve => setImmediate(resolve));
  dom.window.fetch = async (url, options) => {
    requests.push(JSON.parse(options.body));
    return {ok:false,json:async () => ({code,message:'Atualize a página'})};
  };
  next.click();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(requests.length,2);
  assert.deepEqual(requests[0],requests[1]);
  assert.match(form.querySelector('[role=status]').textContent,/envio anterior/);
  assert.ok(form.querySelector('fieldset').disabled);
  dom.window.close();
}
console.log('OK · inicialização repetida e falha na reconfirmação');

// Simula o vencimento do temporizador sem aguardar 45 segundos.
{
  const {dom, form, next, fill, requests} = await setup('types');
  const {window} = dom;
  const timer = window.setTimeout.bind(window);
  let expire, slow;
  window.setTimeout = (fn, ms) => {
    if (ms === 6000) { slow = fn; return 0; }
    if (ms === 45000) { expire = fn; return 0; }
    return timer(fn, ms);
  };
  window.fetch = async (url, options) => {
    requests.push(options.body);
    if (requests.length === 1) {
      return new Promise((resolve,reject) => options.signal.addEventListener('abort', () => reject(Error('timeout'))));
    }
    return {ok:true,json:async () => ({confirmed:true,message:'Recuperado'})};
  };
  fill();
  next.click();
  slow();
  assert.equal(next.textContent,'Aguardando confirmação…');
  assert.ok(next.disabled);
  expire();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(requests.length,1);
  assert.equal(next.textContent,'Tentar novamente');
  next.click();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(requests.length,2);
  assert.equal(requests[0],requests[1]);
  assert.equal(form.querySelector('[role=status]').textContent,'Recuperado');
  dom.window.close();
}
console.log('OK · tempo esgotado e recuperação manual da mesma operação');

{
  const {dom,form,fill,next} = await setup('both');
  const other = dom.window.document.querySelectorAll('.nfg-form')[1];
  assert.ok(!other.hidden);
  assert.notEqual(form.dataset.token,other.dataset.token);
  assert.match(other.dataset.endpoint,/forms\/2\/responses/);
  const ids = [...dom.window.document.querySelectorAll('form [id]')].map(el=>el.id);
  assert.equal(ids.length,new Set(ids).size);
  dom.window.fetch = async url => {
    assert.equal(url,form.dataset.endpoint);
    return {ok:true,json:async()=>({confirmed:true,message:'Salvo',formatted:'<p><strong>Salvo</strong> <a href="https://example.org/" onclick="bad()">Abrir</a><a href="javascript:bad()">X</a></p>'})};
  };
  fill();
  next.click();
  await new Promise(resolve=>setImmediate(resolve));
  const status=form.querySelector('[role=status]');
  assert.equal(status.querySelector('strong').textContent,'Salvo');
  assert.equal(status.querySelectorAll('a[href]').length,1);
  assert.ok(!status.querySelector('[onclick]'));
  assert.ok(!other.querySelector('.nfg-actions').hidden);
  assert.equal(other.querySelector('[role=status]').textContent,'');
  dom.window.close();
}
console.log('OK · formulários na mesma página e confirmação formatada');

// Os dois envios ficam em andamento. O segundo termina primeiro.
{
  const {dom,form,fill,next} = await setup('both');
  const other = dom.window.document.querySelectorAll('.nfg-form')[1];
  const pending = [];
  const tick = () => new Promise(resolve => setImmediate(resolve));
  dom.window.fetch = (url, options) => new Promise(resolve => {
    pending.push({url, token:options.headers['X-NFG-Token'], body:JSON.parse(options.body),
      finish:message=>resolve({ok:true,json:async()=>({confirmed:true,message})})});
  });
  fill(form,'Amostra A');
  fill(other,'Amostra B');
  next.click();
  other.querySelector('button[type=submit]').click();
  assert.equal(pending.length,2);
  assert.notEqual(pending[0].body.operation,pending[1].body.operation);
  for (const [i, target] of [form,other].entries()) {
    assert.equal(pending[i].url,target.dataset.endpoint);
    assert.equal(pending[i].token,target.dataset.token);
    assert.equal(pending[i].body.answers[0],i ? 'Amostra B' : 'Amostra A');
  }
  pending[1].finish('B recebido');
  await tick();
  assert.equal(other.querySelector('[role=status]').textContent,'B recebido');
  assert.equal(form.querySelector('[role=status]').textContent,'');
  assert.equal(form.querySelector('textarea').value,'Amostra A');
  assert.ok(next.disabled);
  pending[0].finish('A recebido');
  await tick();
  assert.equal(form.querySelector('[role=status]').textContent,'A recebido');
  assert.equal(other.querySelector('[role=status]').textContent,'B recebido');
  dom.window.close();
}
console.log('OK · dois envios simultâneos com confirmações em ordem inversa');
