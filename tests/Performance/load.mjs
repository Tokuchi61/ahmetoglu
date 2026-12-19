import { performance } from 'node:perf_hooks'
import { setTimeout as pause } from 'node:timers/promises'

const paths = [
    ['/', 'Ahmetoğlu'], ['/urunler', 'Kablo'], ['/urun/item-1', 'Kablo 1'],
    ['/urunler/grup-1', 'Grup 1'], ['/urunler?q=Kablo', 'Kablo'],
    ['/urunler?sort=az&per_page=24', 'Kablo'], ['/urunler?page=3', 'Kablo'],
    ['/sayfa/sayfa-1', 'Örnek içerik'], ['/iletisim', 'İletişim']
]
const host = 'http://127.0.0.1:18761'
const profiles = {
    smoke: [1], normal: [1, 5, 10, 5, 1], stress: [1, 4, 10, 20, 4, 1],
    spike: [1, 20, 1], soak: Array(30).fill(5), breakpoint: [1, 5, 10, 15, 20, 25, 1]
}
const stages = profiles[process.argv[2] || 'stress']
const probe = await fetch(host + '/urun/item-1', {redirect:'error'})
if (probe.headers.get('x-audit') !== 'isolated' || !(await probe.text()).includes('Kablo 1')) throw Error('Ölçüm ortamı doğrulanamadı')
for (const users of stages) {
    const times = [], first = []
    let failed = 0, sent = 0
    const start = performance.now()
    await Promise.all(Array.from({length:users}, async () => {
        while (sent < 54 && failed < 3) {
            const [path, text] = paths[sent++ % paths.length]
            const at = performance.now()
            try {
                const response = await fetch(host + path, {signal:AbortSignal.timeout(5000),redirect:'error'})
                first.push(performance.now()-at)
                const html = await response.text()
                if (!response.ok || !html.includes(text)) {
                    if (!failed) console.error(path, response.status)
                    failed++
                }
            } catch { failed++ }
            times.push(performance.now()-at)
            await pause(40)
        }
    }))
    const seconds = (performance.now()-start)/1000
    const percentile = (a,p) => a.sort((x,y)=>x-y)[Math.ceil(p*a.length)-1]?.toFixed(1)
    console.log(users, times.length, failed, (times.reduce((a,b)=>a+b,0)/times.length).toFixed(1),
        percentile(times,.5), percentile(times,.95), percentile(times,.99), percentile(first,.5), (times.length/seconds).toFixed(1))
    if (failed) process.exitCode = 1
    if (failed >= 3 || Number(percentile(times,.95)) > 3000) { process.exitCode=1; break }
}
