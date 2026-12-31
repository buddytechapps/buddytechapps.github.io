"""Optional independent scan test. Requires system GStreamer with PNG/videoconvert/ZXing plugins.
Run phase3.test.cjs first to generate the samples. No network or external data used.
"""
import ctypes as C
from ctypes.util import find_library
from pathlib import Path
import json
p=Path(__file__).resolve().parent/'generated'
expected=json.loads((p/'expected.json').read_text())
g=C.CDLL(find_library('gstreamer-1.0'))
def bind(n,r,a):
 f=getattr(g,n);f.restype=r;f.argtypes=a;return f
P=C.c_void_p;I=C.c_int;U=C.c_uint64;S=C.c_char_p
bind('gst_init',None,[P,P])(None,None)
parse=bind('gst_parse_launch',P,[S,P]);state=bind('gst_element_set_state',I,[P,I]);busfn=bind('gst_element_get_bus',P,[P]);pop=bind('gst_bus_timed_pop_filtered',P,[P,U,I]);struct=bind('gst_message_get_structure',P,[P]);getstr=bind('gst_structure_get_string',S,[P,S]);unref=bind('gst_mini_object_unref',None,[P]);objunref=bind('gst_object_unref',None,[P])
def read(f):
 path=str(f).replace('"','\\"')
 pipe=parse(f'filesrc location="{path}" ! pngdec ! videoconvert ! zxing ! fakesink'.encode(),None)
 if not pipe:raise RuntimeError('GStreamer decoder unavailable')
 bus=busfn(pipe);state(pipe,4);value=None
 try:
  for _ in range(5):
   m=pop(bus,800000000,(1<<0)|(1<<1)|(1<<15))
   if not m:break
   s=struct(m)
   if s:
    val=getstr(s,b'symbol')
    if val:value=(getstr(s,b'type').decode(),val.decode())
   unref(m)
   if value:break
 finally:
  state(pipe,1);objunref(bus);objunref(pipe)
 return value
if __name__=="__main__":
 import sys,subprocess
 if len(sys.argv)==2:
  value=read(p/(sys.argv[1]+'.png'))
  print(json.dumps(value))
  sys.exit(0 if value else 1)
 for name,text in expected.items():
  value=None
  for _ in range(4):
   result=subprocess.run([sys.executable,__file__,name],capture_output=True,text=True,timeout=8)
   if result.returncode==0:
    value=json.loads(result.stdout.strip());break
  assert value and value[1]==text,(name,value,text)
  print('PASS independent ZXing decode:',name,value[0],flush=True)
