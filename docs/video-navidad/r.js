const {chromium}=require('playwright');const fs=require('fs');const [,,mode,a,b]=process.argv;
(async()=>{const br=await chromium.launch();const p=await br.newPage({viewport:{width:1080,height:1920},deviceScaleFactor:1});p.on('pageerror',e=>console.log('ERR',e.message));
await p.goto('file://'+__dirname+'/v.html');await p.evaluate(async()=>{await Promise.all([document.fonts.load('100px GV'),document.fonts.load('600 50px M')]);await document.getElementById('logo').decode()});
if(mode==='t'){for(const t of a.split(',')){await p.evaluate(t=>draw(+t),t);await p.screenshot({path:__dirname+`/t_${t}.jpg`,type:'jpeg',quality:85})}}
else for(let i=+a;i<+b;i++){await p.evaluate(t=>draw(t),i/30);await p.screenshot({path:__dirname+`/fr/${String(i).padStart(4,'0')}.jpg`,type:'jpeg',quality:94})}
await br.close()})();
