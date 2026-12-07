import{j as m}from"./app-rPYiHEMX.js";import{a as h}from"./versao-da-app-CJHHPMDv.js";import{f}from"./graficos-rwc1cmm3.js";/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const p=[["path",{d:"M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4",key:"ih7n3h"}],["polyline",{points:"7 10 12 15 17 10",key:"2ggqvy"}],["line",{x1:"12",x2:"12",y1:"15",y2:"3",key:"1vk2je"}]],y=h("Download",p),b=()=>{const t=[];for(const o of Array.from(document.styleSheets))try{for(const r of Array.from(o.cssRules))t.push(r.cssText)}catch{}return t.join(`
`)},g=t=>t.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");function S({ficheiro:t,periodo:o}){const r=()=>{var c,i;const s=document.getElementById("conteudo");if(!s)return;const a=s.cloneNode(!0);if(a.querySelectorAll('[data-sem-exportar], script, [role="status"], [role="alert"]').forEach(e=>e.remove()),a.querySelectorAll("[data-grafico], [data-tabela]").forEach(e=>{e.classList.remove("hidden","max-h-64","overflow-auto"),e.hasAttribute("data-tabela")&&e.classList.add("mt-3")}),a.querySelectorAll('[role="status"]').forEach(e=>e.remove()),a.querySelectorAll("a").forEach(e=>e.replaceWith(...Array.from(e.childNodes))),a.querySelectorAll("button").forEach(e=>e.removeAttribute("onclick")),a.querySelectorAll('[class*="transition-opacity"]').forEach(e=>e.classList.remove("opacity-50")),o){const e=a.querySelector("h1"),n=document.createElement("p");n.className="text-muted-foreground mt-1 text-sm font-medium",n.textContent=`Período: ${o}`,(c=e==null?void 0:e.parentElement)==null||c.appendChild(n)}const d=((i=s.querySelector("h1"))==null?void 0:i.textContent)??"Análise",u=`<!doctype html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${g(d)}</title>
<style>
${b()}
body { margin: 0; background: #f5f5f3; color: #1a1a1a; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
#conteudo { padding-top: 2rem; padding-bottom: 2rem; }
</style>
</head>
<body>
${a.outerHTML}
</body>
</html>`,l=document.createElement("a");l.href=URL.createObjectURL(new Blob([u],{type:"text/html;charset=utf-8"})),l.download=`${t}${o?`-${o.replace(/[^\p{L}\p{N}]+/gu,"-")}`:""}.html`,document.body.appendChild(l),l.click(),l.remove(),setTimeout(()=>URL.revokeObjectURL(l.href),1e3)};return m.jsxs("button",{type:"button","data-sem-exportar":!0,onClick:r,title:"Guarda esta página num ficheiro HTML para partilhar",className:"inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-teal-700 dark:border-slate-600 dark:bg-transparent dark:text-slate-100 dark:hover:bg-white/10",children:[m.jsx(y,{className:"size-4","aria-hidden":"true"}),"Partilhar (HTML)"]})}const v=["jan","fev","mar","abr","mai","jun","jul","ago","set","out","nov","dez"],$=t=>`${v[Number(t.slice(5))-1]} ${t.slice(2,4)}`,A=(t,o="")=>t.map(r=>[r.rotulo,r.valor===null?"—":`${f(r.valor)}${o}`]),L=(t,o)=>t===o?t??"":`${t} a ${o}`;export{S as B,$ as a,L as n,A as t};
