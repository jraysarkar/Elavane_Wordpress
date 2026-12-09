# Category card photos: tops = head to hip, bottoms = waist to feet, same scale, 2:3.
import sys
from PIL import Image, ImageFilter, ImageChops, ImageDraw
TOPS={'exclusives':3131,'tshirt':4219,'shirts':4358,'polo':3763,'sweatshirts':3368,'hoodies':3579,'jackets':4101}
BOTS={'jeans':4083,'cargo':2433,'linen':2425,'relaxed':2467,'smart':2475}
def mask(im):
    w,h=im.size; f=4
    s=im.resize((w//f,h//f)).filter(ImageFilter.GaussianBlur(1.5)); sw,sh=s.size
    px=[s.getpixel((x,y)) for x in list(range(0,6))+list(range(sw-6,sw)) for y in range(0,6)]
    bg=tuple(sorted(p[i] for p in px)[len(px)//2] for i in range(3))
    d=ImageChops.difference(s,Image.new('RGB',s.size,bg)).convert('L').point(lambda v:255 if v>40 else 0)
    rows={}
    for y in range(sh):
        xs=[x for x in range(sw) if d.getpixel((x,y))]
        if len(xs)>3: rows[y*f]=(xs[0]*f,xs[-1]*f)
    return rows
def extent(rows,y0,y1):
    xs=[v for y,v in rows.items() if y0<=y<=y1]
    return min(a for a,b in xs), max(b for a,b in xs)
def padcrop(im,x0,y0,cw,ch):
    # Outside the photo: fill with its own background colour (top row of pixels).
    w,h=im.size
    bg=im.resize((1,1),box=(0,0,w,max(1,h//50))).getpixel((0,0))
    c=Image.new('RGB',(int(cw),int(ch)),bg)
    c.paste(im.crop((max(0,int(x0)),max(0,int(y0)),min(w,int(x0+cw)),min(h,int(y0+ch)))),(max(0,-int(x0)),max(0,-int(y0))))
    return c
def crop_top(im):
    w,h=im.size; rows=mask(im); top=min(rows)
    # head width: the figure's extent just under the head top (first 6% of height)
    hx0,hx1=extent(rows,top+int(0.02*h),top+int(0.06*h))
    head=hx1-hx0
    ch=head*7.2           # crop shows ~7 head-widths: head to hip
    cw=ch/1.5; cx=(hx0+hx1)/2
    y0=top-0.06*ch
    if y0+ch>h: ch=(h-top)/0.94; cw=ch/1.5; y0=top-0.06*ch
    x0=max(0,min(w-cw,cx-cw/2))
    return padcrop(im,x0,y0,cw,ch)
def crop_bot(im):
    w,h=im.size; rows=mask(im); top,bot=min(rows),max(rows); fh=bot-top
    y0=top+0.40*fh; y1=bot+0.035*fh; ch=y1-y0; cw=ch/1.5
    lx0,lx1=extent(rows,int(top+0.55*fh),bot); cx=(lx0+lx1)/2
    x0=max(0,min(w-cw,cx-cw/2))
    if y0+ch>h: y0=h-ch
    return padcrop(im,x0,y0,cw,ch)
out=[]
for grp,fn in ((TOPS,crop_top),(BOTS,crop_bot)):
    for slug,a in grp.items():
        im=Image.open(f'orig/{a}.png').convert('RGB')
        c=fn(im).resize((800,1200),Image.LANCZOS)
        c.save(f'out/elvane-category-{slug}.jpg',quality=84,optimize=True,progressive=True)
        out.append((slug,c))
W,H=160,240
sheet=Image.new('RGB',(W*7,(H+14)*2),'white'); d=ImageDraw.Draw(sheet)
for i,(s,c) in enumerate(out):
    r,col=(0,i) if i<7 else (1,i-7)
    sheet.paste(c.resize((W,H)),(col*W,r*(H+14))); d.text((col*W+3,r*(H+14)+H+1),s,fill='black')
sheet.save('crops.jpg',quality=80)
