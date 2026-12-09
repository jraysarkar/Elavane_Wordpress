# Trousers home banner: three panels, waist-to-feet | full length | waist-to-feet.
import sys
sys.path.insert(0,'cats')
from PIL import Image, ImageDraw
import importlib.util
spec=importlib.util.spec_from_file_location('c','cats/crop.py')
src=open('cats/crop.py').read().split('out=[]')[0]   # helper functions only
ns={}; exec(src,ns)
W,H,G=1920,1200,8
MW=860                      # middle panel: wider than a 2:3 crop of the banner (800 px), so cards and phones show it alone
SW=(W-2*G-MW)//2
def panel_full(im,PW):
    w,h=im.size; rows=ns['mask'](im); top,bot=min(rows),max(rows); fh=bot-top
    # As much of the photo as fits the panel's shape, kept inside the photo (no padding).
    ch=min(h,w*H/PW); cw=ch*PW/H
    x0a,x1a=ns['extent'](rows,top,bot); cx=(x0a+x1a)/2
    x0=max(0,min(w-cw,cx-cw/2)); y0=max(0,min(h-ch,top-0.06*fh))
    return im.crop((int(x0),int(y0),int(x0+cw),int(y0+ch)))
def panel_legs(im,PW):
    w,h=im.size; rows=ns['mask'](im); top,bot=min(rows),max(rows); fh=bot-top
    y0=top+0.36*fh; y1=bot+0.04*fh; ch=y1-y0; cw=ch*PW/H
    lx0,lx1=ns['extent'](rows,int(top+0.55*fh),bot); cx=(lx0+lx1)/2
    return ns['padcrop'](im,cx-cw/2,y0,cw,ch)
def build(name,left,mid,right):
    out=Image.new('RGB',(W,H),'white')
    x=0
    for a,fn,PW in ((left,panel_legs,SW),(mid,panel_full,MW),(right,panel_legs,SW)):
        im=Image.open(f'cats/orig/{a}').convert('RGB')
        out.paste(fn(im,PW).resize((PW,H),Image.LANCZOS),(x,0))
        x+=PW+G
    out.save(f'banner/{name}.jpg',quality=86,optimize=True,progressive=True)
    out.resize((960,600)).save(f'banner/{name}_s.jpg',quality=80)
build('D','2433.png','2472.png','2475.png')
