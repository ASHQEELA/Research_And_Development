from pathlib import Path
from playwright.sync_api import sync_playwright
import os, shutil
root=Path(__file__).resolve().parents[1]
chromium=os.environ.get('CHROMIUM_PATH') or shutil.which('chromium')
s=(root/'js/script.js').read_text(); code=s[s.index('  // Kanban auto-scroll:'):s.index('  async function openTaskDetail(')]
with sync_playwright() as p:
 b=p.chromium.launch(executable_path=chromium,args=['--no-sandbox']); page=b.new_page(viewport={'width':1000,'height':700},has_touch=True)
 def setup(page):
  page.set_content('<body class="admin-body"><header class="admin-topbar" style="height:70px"></header><div id="taskBoard" class="kanban-v3" style="margin:20px;width:700px;height:420px">'+''.join(f'<section class="kan-col-v3" data-kanban-status="{st}"><header>{st}</header><div class="kan-dropzone">'+ ('<article class="task-card-v3" draggable="true" data-task-id="t1"><button class="task-drag-handle">drag</button><div>Test task</div></article>' if i==0 else '')+'</div></section>' for i,st in enumerate(['Backlog','In Progress','On Hold','Review','Completed','Cancelled']))+'</div></body>')
  page.add_style_tag(content=(root/'css/style.css').read_text()); page.add_style_tag(content='body {margin:0} .admin-topbar {position:static!important;margin:0!important;padding:0!important} #taskBoard{display:grid!important;grid-template-columns:repeat(6,245px)!important;overflow-x:auto!important;} .kan-col-v3{min-height:350px;}')
  page.evaluate('''() => {window.taskDrag=null;window.taskDragFrame=0;window.taskDragListenersBound=false;window.q=x=>document.querySelector(x);window.qa=x=>Array.from(document.querySelectorAll(x));window.moves=[];window.moveTask=(id,status)=>moves.push([id,status]);}'''); page.add_script_tag(content=code+'\nbindTaskBoard();')
 setup(page)
 box=page.locator('#taskBoard').bounding_box(); card=page.locator('.task-card-v3').bounding_box(); print(box,card)
 x=card['x']+50;y=card['y']+40; right=box['x']+box['width']-5; left=box['x']+5
 # real native desktop drag via mouse events
 page.mouse.move(x,y);page.mouse.down();page.mouse.move(x+25,y,steps=6);page.mouse.move(right,y,steps=12);page.wait_for_timeout(1450)
 pos=page.locator('#taskBoard').evaluate('(el)=>el.scrollLeft'); print('native right scroll',pos); assert pos>300
 target=page.evaluate('([x,y])=>document.elementFromPoint(x,y).closest("[data-kanban-status]").dataset.kanbanStatus',[right,y]); print('target',target)
 page.mouse.move(right-80,y,steps=3); target=page.evaluate('([x,y])=>document.elementFromPoint(x,y).closest("[data-kanban-status]").dataset.kanbanStatus',[right-80,y]); page.mouse.up();page.wait_for_timeout(150); print('moves',page.evaluate('moves')); assert page.evaluate('moves')==[['t1',target]]
 assert not page.locator('#taskBoard').evaluate('e=>e.classList.contains("is-task-dragging")')
 # reset then native drag to right and reverse direction
 page.locator('#taskBoard').evaluate('e=>e.scrollLeft=0');page.wait_for_timeout(150)
 page.mouse.move(x,y);page.mouse.down();page.mouse.move(x+25,y,steps=6);page.mouse.move(right,y,steps=12);page.wait_for_timeout(850);before=page.locator('#taskBoard').evaluate('e=>e.scrollLeft');page.mouse.move(left,y,steps=10);page.wait_for_timeout(550);after=page.locator('#taskBoard').evaluate('e=>e.scrollLeft');print('reverse',before,after);assert after<before-100
 page.keyboard.press('Escape');page.mouse.up();page.wait_for_timeout(100);assert page.evaluate('taskDrag===null');assert len(page.evaluate('moves'))==1
 # real touch via CDP, in a fresh browser context
 page.close();page=b.new_page(viewport={'width':1000,'height':700},has_touch=True);setup(page)
 page.locator('#taskBoard').evaluate('e=>e.scrollLeft=0');page.wait_for_timeout(100); handle=page.locator('.task-drag-handle').bounding_box(); hx=handle['x']+handle['width']/2;hy=handle['y']+handle['height']/2; c=page.context.new_cdp_session(page)
 c.send('Input.dispatchTouchEvent',{'type':'touchStart','touchPoints':[{'x':hx,'y':hy}]});c.send('Input.dispatchTouchEvent',{'type':'touchMove','touchPoints':[{'x':right,'y':hy}]});page.wait_for_timeout(1300); pos=page.locator('#taskBoard').evaluate('e=>e.scrollLeft');print('touch scroll',pos);assert pos>300
 target=page.evaluate('([x,y])=>document.elementFromPoint(x,y).closest("[data-kanban-status]").dataset.kanbanStatus',[right,hy]);c.send('Input.dispatchTouchEvent',{'type':'touchEnd','touchPoints':[]});page.wait_for_timeout(100);print('touch moves',page.evaluate('moves'));assert page.evaluate('moves')[-1]==['t1',target];assert page.evaluate('taskDrag===null');assert page.locator('.task-touch-ghost').count()==0
 # Vertical page auto-scroll while dragging a card near the lower viewport edge.
 page.close();page=b.new_page(viewport={'width':1000,'height':700});setup(page)
 page.locator('#taskBoard').evaluate("e=>{e.style.height='1400px';document.body.style.minHeight='1600px'}")
 card=page.locator('.task-card-v3').bounding_box();x=card['x']+50;y=card['y']+40
 page.mouse.move(x,y);page.mouse.down();page.mouse.move(x+25,y,steps=6);page.mouse.move(x+100,690,steps=12);page.wait_for_timeout(750)
 v=page.evaluate('document.scrollingElement.scrollTop');print('vertical scroll',v);assert v>100
 page.keyboard.press('Escape');page.mouse.up();page.wait_for_timeout(100);assert page.evaluate('taskDrag===null');assert not page.evaluate('moves')
 b.close()
 print('Kanban browser regression passed.')
