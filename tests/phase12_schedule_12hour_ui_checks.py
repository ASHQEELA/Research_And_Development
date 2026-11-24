from pathlib import Path
root=Path(__file__).resolve().parents[1]
js=(root/'js/script.js').read_text(encoding='utf-8')
css=(root/'css/style.css').read_text(encoding='utf-8')
svc=(root/'app/Services/ResearchNewsService.php').read_text(encoding='utf-8')
idx=(root/'index.php').read_text(encoding='utf-8')

def ck(v,m):
    if not v: raise SystemExit('FAIL: '+m)
    print('PASS:',m)

ck('openNewsSchedulePicker' in js,'Schedule button uses a dedicated picker')
ck("prompt('Schedule publication" not in js,'Legacy raw schedule prompt removed')
ck('data-news-period="AM"' in js and 'data-news-period="PM"' in js,'AM/PM click buttons exist')
for value in ['9:00 AM','12:00 PM','3:00 PM','6:00 PM','9:00 PM']:
    ck(value in js,'Quick time button exists: '+value)
for value in ['+1 Hour','+3 Hours','+6 Hours','+12 Hours','+24 Hours']:
    ck(value in js,'Quick delay button exists: '+value)
ck('newsFormat12' in js and 'hour12:true' in js,'Queue and preview use 12-hour formatting')
ck("x.scheduled_publish_at?newsFormat12" in js,'Schedule table uses explicit 12-hour formatter')
ck('Choose a future publication time.' in js,'Client rejects past schedule times')
ck('Scheduled publish time must be in the future.' in svc,'Server rejects past schedule times')
ck('.news-period-toggle' in css and '.news-schedule-preview' in css,'Schedule picker styling exists')
ck('phase12-4-12hour-schedule' in idx,'Cache version updated for schedule UI')
print('Phase 12 12-hour schedule UI checks passed.')
