import { spawn } from 'node:child_process'
import { mkdtemp, rm } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { setTimeout as pause } from 'node:timers/promises'
import { once } from 'node:events'

const host = 'http://127.0.0.1:18761'
const probe = await fetch(host + '/urunler', {redirect:'error'})
if (probe.headers.get('x-audit') !== 'isolated' || !(await probe.text()).includes('Kablo')) throw Error('Yanlış ortam')
const profile = await mkdtemp(join(tmpdir(), 'katalog-'))
const chrome = spawn('C:/Program Files/Google/Chrome/Application/chrome.exe', [
    '--headless=new','--remote-debugging-pipe','--user-data-dir='+profile,
    '--no-first-run','--disable-background-networking','--disable-sync','--no-default-browser-check',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1','about:blank'
], {stdio:['ignore','ignore','ignore','pipe','pipe'],windowsHide:true})
const pending = new Map()
let seq=0, buffer='', sessionId, loaded
chrome.stdio[4].setEncoding('utf8').on('data', chunk => {
    const parts = (buffer+chunk).split('\0')
    buffer = parts.pop()
    for (const part of parts) {
        const msg=JSON.parse(part)
        if (msg.method==='Page.loadEventFired') loaded=true
        pending.get(msg.id)?.(msg)
    }
})
function send(method,params={}) {
    const id=++seq
    return new Promise((resolve,reject)=>{
        const timer=setTimeout(()=>reject(Error(method)),15000)
        pending.set(id,msg=>{
            clearTimeout(timer)
            pending.delete(id)
            if (msg.error) reject(Error(msg.error.message))
            else resolve(msg.result)
        })
        chrome.stdio[3].write(JSON.stringify({id,method,params,sessionId})+'\0')
    })
}
try {
    console.log((await send('Browser.getVersion')).product)
    const {targetId}=await send('Target.createTarget',{url:'about:blank'})
    sessionId=(await send('Target.attachToTarget',{targetId,flatten:true})).sessionId
    await send('Page.enable')
    await send('Network.enable')
    await send('Network.setCacheDisabled',{cacheDisabled:true})
    await send('Page.addScriptToEvaluateOnNewDocument',{source:`
        window.vitals={cls:0,lcp:null}
        new PerformanceObserver(l=>{for(const e of l.getEntries())Object.assign(vitals,{lcp:e.startTime,lcpTag:e.element?.tagName,lcpUrl:e.url,lcpLoad:e.loadTime})}).observe({type:'largest-contentful-paint',buffered:true})
        new PerformanceObserver(l=>{for(const e of l.getEntries())if(!e.hadRecentInput)vitals.cls+=e.value}).observe({type:'layout-shift',buffered:true})
    `})
    const samples=Number(process.env.BROWSER_SAMPLES || 3)
    if(!Number.isInteger(samples)||samples<1||samples>20) throw Error('Örnek sayısı 1 ile 20 arasında olmalı.')
    for(const width of [1440,390]){
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width===390})
        for(const path of ['/urunler','/urunler?per_page=48','/urun/item-1']){
            for(let i=0;i<samples;i++){
                loaded=false
                await send('Page.navigate',{url:host+path})
                for(let n=0;n<200&&!loaded;n++) await pause(50)
                if(!loaded) throw Error('Süre aşıldı')
                await pause(1000)
                const {result}=await send('Runtime.evaluate',{returnByValue:true,expression:`(()=>{
                    const nav=performance.getEntriesByType('navigation')[0], files=performance.getEntriesByType('resource')
                    const hint=document.querySelector('link[rel=preload][as=image]')
                    const cover=document.querySelector('main img[fetchpriority=high]')
                    const downloads=files.filter(file=>file.name===hint?.href)
                    const imageReady=hint && cover?.currentSrc===hint.href && cover.naturalWidth>0 && downloads.length===1
                    const cards=[...document.querySelectorAll('[data-product-card]')]
                    const levels=cards.map(card=>{
                        const frame=card.firstElementChild.getBoundingClientRect()
                        const link=card.querySelector('[data-product-card-link]').getBoundingClientRect()
                        return {height:frame.height,offset:link.top-frame.top}
                    })
                    const cardsAligned=levels.every(item=>Math.abs(item.height-levels[0].height)<1 && Math.abs(item.offset-levels[0].offset)<1)
                    const opener=document.querySelector('[data-gallery-open]')
                    let galleryFits=true
                    if(opener){
                        opener.click()
                        const dialog=document.querySelector('[data-viewer]')
                        galleryFits=dialog.open && getComputedStyle(dialog).backgroundColor==='rgba(0, 0, 0, 0)'
                            && getComputedStyle(dialog.querySelector('[data-large]')).objectFit==='contain'
                        dialog.querySelector('[data-close]').click()
                    }
                    return {cardsAligned,galleryFits,imageReady:Boolean(imageReady),imageStart:downloads[0]?.startTime,imageEnd:downloads[0]?.responseEnd,...vitals,ttfb:nav.responseStart,load:nav.loadEventEnd,fcp:performance.getEntriesByName('first-contentful-paint')[0]?.startTime,
                        bytes:nav.transferSize+files.reduce((a,b)=>a+b.transferSize,0),dom:document.querySelectorAll('*').length,
                        ok:document.body.innerText.includes('Kablo')&&!!document.querySelector('img')?.naturalWidth&&document.documentElement.scrollWidth<=innerWidth,
                        errors:files.filter(r=>r.responseStatus>=400).map(r=>r.name)}
                })()`})
                console.log(JSON.stringify({width,path,...result.value}))
                if(!result.value?.ok||!result.value.imageReady||!result.value.cardsAligned||!result.value.galleryFits||result.value.errors.length)process.exitCode=1
            }
        }
    }
} finally {
    const exit=once(chrome,'exit')
    await send('Browser.close').catch(()=>chrome.kill())
    await Promise.race([exit,pause(3000)])
    if(chrome.exitCode===null)chrome.kill()
    await rm(profile,{recursive:true,force:true,maxRetries:4})
}
