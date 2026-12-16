(() => {
  const get=id=>document.getElementById('rt-'+id)
  const number=n=>n==null?'—':n.toLocaleString('es-DO')
  const add=(parent,tag,text)=>{
    const el=document.createElement(tag)
    el.textContent=text
    parent.append(el)
    return el
  }
  const active=()=>!document.hidden && !document.getElementById('tiempo-real').hidden
  const endpoint=document.getElementById('tiempo-real').dataset.endpoint
  const names={mobile:'Celular',desktop:'Computadora',tablet:'Tableta','(not set)':'Sin identificar',
    generate_lead:'Consulta enviada',whatsapp_click:'Clic en WhatsApp',view_property:'Ficha de propiedad',
    page_view:'Página vista',session_start:'Inicio de sesión',first_visit:'Primera visita',user_engagement:'Interacción'}
  const region=Intl.DisplayNames && new Intl.DisplayNames(['es'],{type:'region'})
  const country=k=>/^[A-Z]{2}$/.test(k)?(region?.of(k) || k):'Sin identificar'
  let zoom=1, selected='', shapes={}, loading=false, places=[]
  const scale=n=>{zoom=Math.max(1,Math.min(5,n));get('map').style.width=zoom*100+'%'}
  get('more').onclick=()=>scale(zoom+1)
  get('less').onclick=()=>scale(zoom-1)
  function select(k){
    selected=k
    paint()
    if(shapes[k]){
      scale(Math.max(zoom,3))
      const rect=shapes[k].getBoundingClientRect(),pan=get('pan'),box=pan.getBoundingClientRect()
      pan.scrollLeft+=rect.left-box.left+(rect.width-pan.clientWidth)/2
      pan.scrollTop+=rect.top-box.top+(rect.height-pan.clientHeight)/2
    }
  }
  function paint(){
    const counts=new Map(places)
    for(const [k,path] of Object.entries(shapes)){
      path.toggleAttribute('data-active',!!counts.get(k))
      path.toggleAttribute('data-selected',!!counts.get(k)&&selected===k)
    }
    get('place').textContent=counts.get(selected)?country(selected)+' · '+number(counts.get(selected))+' usuarios activos':
      places.length?'Selecciona un país con actividad.':'Sin actividad localizada.'
  }
  async function map(){
    if(loading || shapes.DO) return
    loading=true
    try{
      const r=await fetch('/marketing-world.json',{signal:AbortSignal.timeout(8000)})
      if(!r.ok) throw Error()
      const paths=await r.json()
      get('pan').hidden=false
      for(const [key,d] of Object.entries(paths)){
        const path=document.createElementNS('http://www.w3.org/2000/svg','path')
        path.setAttribute('d',d)
        path.onclick=()=>{if(path.hasAttribute('data-active'))select(key)}
        get('map').append(path)
        shapes[key]=path
      }
      paint()
    }catch{get('pan').hidden=true}
    finally{loading=false}
  }
  const bars=Array.from({length:30},(_,i)=>{
    const item=add(get('bars'),'div','')
    return {item,caption:add(item,'span',''),bar:add(item,'i',''),minute:29-i}
  })
  function render(data){
    for(const [id,key,i] of [['five','short',0],['users','totals',0],['views','totals',1],['keys','totals',2]]){
      const text=number(data[key]?(data[key][0]?.[i+1]??0):null)
      const el=get(id)
      if(text!==el.textContent){
        el.textContent=text
        el.classList.remove('rt-change')
        void el.offsetWidth
        el.classList.add('rt-change')
      }
    }
    const values=new Map(data.minute||[]),max=Math.max(1,...values.values())
    for(const {item,caption,bar,minute} of bars){
      const n=data.minute?(values.get(String(minute))||0):null
      item.title=(minute?'Hace '+minute+' min':'Ahora')+' · '+number(n)
      item.setAttribute('aria-label',item.title)
      caption.textContent=n?number(n):n===null?'—':''
      bar.style.height=120*n/max+'px'
    }
    places=data.countries||[]
    paint()
    if(!data.countries)get('place').textContent='Ubicación no disponible.'
    const list=(id,rows)=>{
      const box=get(id)
      const focused=box.contains(document.activeElement)?document.activeElement.dataset.code:null
      box.replaceChildren()
      if(!rows?.length){add(box,'p',rows?'Sin actividad registrada.':'Sin lectura disponible.');return}
      const total=rows.reduce((sum,row)=>sum+row[1],0)
      for(const [key,n] of [...rows].sort((a,b)=>b[1]-a[1]).slice(0,8)){
        const geo=id==='countries'
        const row=add(box,geo&&shapes[key]?'button':'div','')
        row.className='rt-row'
        add(row,'span',geo?country(key):Object.hasOwn(names,key)?names[key]:key)
        add(row,'b',number(n))
        if(row.tagName==='BUTTON'){
          row.type='button'
          row.dataset.code=key
          row.onclick=()=>select(key)
          if(focused===key)row.focus({preventScroll:true})
        }
        if(id==='devices'){
          const meter=add(box,'i','')
          meter.className='rt-meter'
          meter.style.width=(total?n*100/total:0)+'%'
        }
      }
    }
    for(const key of ['countries','cities','devices','pages','audiences','events'])list(key,data[key])
    list('actions',data.events?.filter(([k])=>['generate_lead','whatsapp_click','view_property'].includes(k)))
    list('keyEvents',data.events?.filter(r=>r[2]>0).map(([k,,n])=>[k,n]))
  }
  let timer,busy=false
  async function update(){
    if(!active()||busy)return
    busy=true
    let data={}
    const shapeTask=map()
    get('time').textContent='Actualizando…'
    try{
      const response=await fetch(endpoint,{headers:{Accept:'application/json'},cache:'no-store',signal:AbortSignal.timeout(35000)})
      if(response.ok)data=await response.json()
    }catch{ /* Un error de conexión no equivale a cero visitantes. */ }
    await shapeTask
    busy=false
    if(!active())return
    render(data)
    const count=Object.keys(data).length
    get('time').textContent=count===0?'Sin lectura de Google. Comprueba la conexión o vuelve a autorizar.':
      (count<9?'Lectura incompleta · ':'Actualizado · ')+new Date().toLocaleTimeString('es-DO')
    timer=setTimeout(update,30000)
  }
  function visible(){clearTimeout(timer);if(active())update()}
  if(!endpoint){
    render({})
    map().then(()=>{get('place').textContent='Conecta Google para ver la actividad por país.'})
    return
  }
  document.addEventListener('visibilitychange',visible)
  update()
})()
