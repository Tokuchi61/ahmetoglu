import {spawn} from 'node:child_process'
import {createInterface} from 'node:readline'
import {once} from 'node:events'

for (const count of [1, 4, 8]) {
    const workers = Array.from({length:count}, (_, i) => {
        const process = spawn('php', ['artisan','catalog:measure-writes',String(i),'--no-interaction'],{windowsHide:true,timeout:60000,stdio:['pipe','pipe','inherit']})
        const lines = createInterface({input: process.stdout})[Symbol.asyncIterator]()
        return {process, lines, exit:once(process, 'close')}
    })
    try {
        const ready = await Promise.all(workers.map(w=>w.lines.next()))
        if (ready.some(r=>r.value!=='READY')) throw Error('Yazma ortamı doğrulanamadı.')
        const start=performance.now()
        for (const w of workers) w.process.stdin.end('START\n')
        const times=(await Promise.all(workers.map(async w=>JSON.parse((await w.lines.next()).value)))).flat().sort((a,b)=>a-b)
        const elapsed=performance.now()-start
        if ((await Promise.all(workers.map(w=>w.exit))).some(([code])=>code!==0) || times.length!==60*count) throw Error('Ölçüm eksik.')
        console.log(JSON.stringify({workers:count,transactions:times.length,p50:times[Math.ceil(times.length*.5)-1],p95:times[Math.ceil(times.length*.95)-1],perSecond:1000*times.length/elapsed}))
    } finally {
        for (const w of workers) if(w.process.exitCode===null) w.process.kill()
    }
}
