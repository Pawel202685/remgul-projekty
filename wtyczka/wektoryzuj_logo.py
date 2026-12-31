import numpy as np, potrace
from PIL import Image
from scipy import ndimage as nd
K=3
im=Image.open('p-000.png').convert('RGB'); W,H=im.size
a=np.asarray(im.resize((W*K,H*K),Image.LANCZOS)).astype(float)
P=np.array([[0,20,39],[255,210,0],[255,255,255],[0,174,255]],float)
# pokrycie: ile koloru nad granatem (największy kanał)
cov=np.clip((a.max(2)-39)/(255-39),0,1)
m=cov>.5
lab=((a[...,None,:]-P[1:])**2).sum(-1).argmin(-1)   # 0 zolty 1 bialy 2 nieb
cc,n=nd.label(m); size=nd.sum(m,cc,range(1,n+1))
W0=np.zeros(m.shape,bool);Y=W0.copy();B=W0.copy()
core=cov>.85
for i,sl in enumerate(nd.find_objects(cc)):
    if size[i]<14*K*K/3: continue
    r=cc[sl]==i+1; l=lab[sl][r&core[sl]] if (r&core[sl]).any() else lab[sl][r]
    f=[(l==k).mean() for k in range(3)]
    if f[0]>.9: Y[sl]|=r
    elif f[2]>.9 and size[i]>3000: B[sl]|=r
    elif f[0]<.01: W0[sl]|=r
    else:
        W0[sl]|=r
        y=r&(lab[sl]==0); y=nd.binary_opening(y,iterations=3); y=nd.binary_dilation(y,iterations=1)&r
        Y[sl]|=y; print('mieszany',sl,[round(x,3) for x in f])
def path(b):
    c=potrace.Bitmap(~b).trace(turdsize=20,alphamax=1.0,opttolerance=.5); q=lambda p:f'{p.x/K:.1f} {p.y/K:.1f}'
    o=[]
    for k in c:
        o.append('M'+q(k.start_point))
        for s in k.segments: o.append(f'L{q(s.c)}L{q(s.end_point)}' if s.is_corner else f'C{q(s.c1)} {q(s.c2)} {q(s.end_point)}')
        o.append('Z')
    return ''.join(o)
# ramka: dokładny prostokąt
ys,xs=np.where(W0); x0,x1,y0,y1=xs.min()/K,(xs.max()+1)/K,ys.min()/K,(ys.max()+1)/K; print('ramka',x0,x1,y0,y1)
def svg(vb,extra=''):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb}"><path fill="#fff" d="{path(W0)}"/><path fill="#ffd200" d="{path(Y)}"/><path fill="#00aeff" d="{path(B)}"/></svg>'
s=svg(f'{x0:.1f} {y0:.1f} {x1-x0:.1f} {y1-y0:.1f}'); open('logo-pelne.svg','w').write(s); print(len(s), (x1-x0)/(y1-y0))
