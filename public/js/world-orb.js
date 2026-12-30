"use strict";
/*
 * Rosto do World: o LiveOrb (anexo) em JavaScript puro, sem React.
 * Esfera com dois olhos em cápsula que seguem o ponteiro, piscam e olham em volta quando o ponteiro para.
 * Sem WebGL, mostra a versão em CSS (gradiente + olhos). Uso: WorldOrb.mount(elemento) — o elemento define o tamanho.
 */
window.WorldOrb = (() => {
  const VERT = "attribute vec2 a_position;void main(){gl_Position=vec4(a_position,0.0,1.0);}";
  const FRAG = `precision highp float;
uniform vec2 u_resolution;uniform float u_time;uniform vec2 u_look;uniform float u_blink;
uniform vec3 u_eye;uniform vec3 u_c1;uniform vec3 u_c2;uniform vec3 u_c3;
float hash(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453123);}
float noise(vec2 p){vec2 i=floor(p);vec2 f=fract(p);float a=hash(i);float b=hash(i+vec2(1.0,0.0));float c=hash(i+vec2(0.0,1.0));float d=hash(i+vec2(1.0,1.0));vec2 u=f*f*(3.0-2.0*f);return mix(a,b,u.x)+(c-a)*u.y*(1.0-u.x)+(d-b)*u.x*u.y;}
float fbm(vec2 p){float v=0.0;float a=0.5;mat2 m=mat2(1.6,1.2,-1.2,1.6);for(int i=0;i<5;i++){v+=a*noise(p);p=m*p;a*=0.5;}return v;}
vec3 orient(vec3 p,vec2 look){float yaw=look.x*0.92;float pitch=-look.y*0.78;float cy=cos(yaw);float sy=sin(yaw);float cp=cos(pitch);float sp=sin(pitch);vec3 q=vec3(p.x,p.y*cp-p.z*sp,p.y*sp+p.z*cp);return vec3(q.x*cy+q.z*sy,q.y,-q.x*sy+q.z*cy);}
float eyeMask(vec3 n,vec3 e,vec3 right,vec3 up,float halfH,float rad){float facing=dot(n,e);float x=dot(n,right)-dot(e,right);float y=dot(n,up)-dot(e,up);y-=clamp(y,-halfH,halfH);float d=length(vec2(x,y))-rad;float fill=1.0-smoothstep(-0.01,0.01,d);return fill*smoothstep(0.12,0.32,facing);}
vec3 wash(vec3 n,float t){vec2 q=n.xy*2.2+n.z*0.85;vec2 w1=vec2(fbm(q*1.4+vec2(t*0.22,t*0.18)),fbm(q*1.4+vec2(-t*0.16,t*0.24)+4.1));q+=(w1-0.5)*0.72;float f=fbm(q*2.1+vec2(0.0,t*0.12));float g=fbm(q*4.6-vec2(t*0.2,0.0));vec3 col=mix(u_c1,u_c2,smoothstep(0.28,0.72,f));return mix(col,u_c3,pow(smoothstep(0.42,0.9,g),1.4));}
void main(){vec2 uv=(gl_FragCoord.xy/u_resolution.xy)*2.0-1.0;float radius=0.94;vec2 p=uv/radius;float r2=dot(p,p);
float edge=1.0-smoothstep(0.985,1.012,sqrt(max(r2,0.0)));if(edge<=0.001){gl_FragColor=vec4(0.0);return;}
float z=sqrt(max(1.0-r2,0.0));vec3 n=normalize(vec3(p,z));vec2 look=u_look;float lm=length(look);if(lm>1.0)look/=lm;
vec3 right=orient(vec3(1.0,0.0,0.0),look);vec3 up=orient(vec3(0.0,1.0,0.0),look);
vec3 eL=orient(normalize(vec3(-0.32,0.08,1.0)),look);vec3 eR=orient(normalize(vec3(0.32,0.08,1.0)),look);
float halfH=mix(0.128,0.012,u_blink);float rad=mix(0.054,0.062,u_blink);
float eyes=max(eyeMask(n,eL,right,up,halfH,rad),eyeMask(n,eR,right,up,halfH,rad));
vec3 body=wash(n,u_time*0.55);gl_FragColor=vec4(clamp(mix(body,u_eye,clamp(eyes,0.0,1.0)),0.0,1.0),edge);}`;

  // Cores do GoWorld: azul royal, azul céu e um toque de amarelo solar; olhos brancos.
  const C = [[0.086, 0.267, 0.69], [0.231, 0.51, 0.965], [1, 0.83, 0]], EYE = [1, 1, 1];
  const reduce = matchMedia("(prefers-reduced-motion: reduce)");

  function fallback(el) {
    el.classList.add("orb-css");
    el.innerHTML = '<i></i><i></i>';
  }

  function mount(el) {
    const canvas = document.createElement("canvas");
    el.append(canvas);
    const gl = canvas.getContext("webgl", { alpha: true, premultipliedAlpha: false, antialias: false });
    if (!gl) { canvas.remove(); return fallback(el); }
    const sh = (t, s) => { const x = gl.createShader(t); gl.shaderSource(x, s); gl.compileShader(x); return gl.getShaderParameter(x, gl.COMPILE_STATUS) ? x : null; };
    const vs = sh(gl.VERTEX_SHADER, VERT), fs = sh(gl.FRAGMENT_SHADER, FRAG);
    if (!vs || !fs) { canvas.remove(); return fallback(el); }
    const prog = gl.createProgram();
    gl.attachShader(prog, vs); gl.attachShader(prog, fs); gl.linkProgram(prog); gl.useProgram(prog);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, -1, 1, 1, -1, 1, 1]), gl.STATIC_DRAW);
    const loc = gl.getAttribLocation(prog, "a_position");
    gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    const u = n => gl.getUniformLocation(prog, n);
    const U = { res: u("u_resolution"), time: u("u_time"), look: u("u_look"), blink: u("u_blink") };
    gl.uniform3f(u("u_eye"), ...EYE); gl.uniform3f(u("u_c1"), ...C[0]); gl.uniform3f(u("u_c2"), ...C[1]); gl.uniform3f(u("u_c3"), ...C[2]);

    const look = { x: 0, y: 0.08 }, target = { x: 0, y: 0.08 }, glance = { x: 0, y: 0.08 };
    let raf = 0, last = 0, clock = 0, pointerAt = -Infinity, onScreen = true;
    let nextBlink = 1800 + Math.random() * 2400, blinkAt = -1e4, nextGlance = 600 + Math.random() * 900;

    const resize = () => {
      const dpr = Math.min(devicePixelRatio || 1, 2), w = el.clientWidth, h = el.clientHeight;
      if (!w || !h) return;
      canvas.width = Math.floor(w * dpr); canvas.height = Math.floor(h * dpr);
      gl.viewport(0, 0, canvas.width, canvas.height);
    };
    const live = () => onScreen && !reduce.matches && document.visibilityState !== "hidden";
    const wake = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } };

    function tick(now) {
      raf = 0;
      const dt = Math.min(50, Math.max(0, now - last)); last = now;
      const moving = live(); if (moving) clock += dt;
      const steering = now - pointerAt < 3000;
      if (!steering && moving && clock >= nextGlance) {          // ponteiro parado: olha em volta e às vezes para você
        const back = Math.random() < 0.3;
        glance.x = back ? 0 : (Math.random() * 2 - 1) * 0.8;
        glance.y = back ? 0.08 : (Math.random() * 2 - 1) * 0.5;
        nextGlance = clock + 900 + Math.random() * 2100;
      }
      const goal = steering ? target : reduce.matches ? { x: 0, y: 0.08 } : glance;
      const ease = moving ? (steering ? 0.16 : 0.1) : 1;
      look.x += (goal.x - look.x) * ease; look.y += (goal.y - look.y) * ease;
      if (!reduce.matches && clock >= nextBlink) { blinkAt = clock; nextBlink = clock + 2200 + Math.random() * 3800; }
      const bt = (clock - blinkAt) / 1000;
      const b = reduce.matches ? 0 : bt < 0.055 ? bt / 0.055 : bt < 0.1 ? 1 : bt < 0.18 ? 1 - (bt - 0.1) / 0.08 : 0;
      gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT);
      gl.uniform2f(U.res, canvas.width, canvas.height);
      gl.uniform1f(U.time, reduce.matches ? 0 : clock / 1000);
      gl.uniform2f(U.look, look.x, look.y);
      gl.uniform1f(U.blink, b);
      gl.drawArrays(gl.TRIANGLES, 0, 6);
      if (moving) raf = requestAnimationFrame(tick);
    }

    addEventListener("pointermove", e => {
      const r = el.getBoundingClientRect(); if (!r.width) return;
      target.x = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / (r.width / 2)));
      target.y = Math.max(-1, Math.min(1, (r.top + r.height / 2 - e.clientY) / (r.height / 2)));
      pointerAt = performance.now();
      if (onScreen) wake();
    }, { passive: true });
    new ResizeObserver(() => { resize(); cancelAnimationFrame(raf); raf = 0; last = performance.now(); tick(last); }).observe(el);
    new IntersectionObserver(([en]) => { onScreen = en.isIntersecting; if (onScreen) wake(); }).observe(el);
    document.addEventListener("visibilitychange", wake);
    resize(); wake();
  }

  return { mount };
})();
