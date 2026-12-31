/* Klikany schemat wózka: część na rysunku albo przycisk pokazuje opis usterki i usługi. */
(function(){
  var s=document.querySelector('.diag');if(!s)return;
  var start=s.getAttribute('data-akt'),o=null;
  var tylko={'instalacje-gazowe':'gz','regeneracja-akumulatorow':'el'};
  function kazdy(q,f){Array.prototype.forEach.call(s.querySelectorAll(q),f)}
  function akt(k){
    s.setAttribute('data-akt',k);
    kazdy('.cz',function(e){e.classList.toggle('on',e.getAttribute('data-cz')===k)});
    kazdy('.wyb',function(e){e.setAttribute('aria-pressed',e.getAttribute('data-cz')===k)});
    kazdy('.opis',function(e){e.hidden=e.getAttribute('data-cz')!==k});
  }
  function typ(t){
    var k=s.getAttribute('data-akt');
    s.setAttribute('data-typ',t);
    kazdy('.typ button',function(e){e.setAttribute('aria-pressed',e.getAttribute('data-typ')===t)});
    if(tylko[k]&&tylko[k]!==t)k=t==='gz'?'instalacje-gazowe':'regeneracja-akumulatorow';
    akt(s.querySelector('.opis[data-cz="'+k+'"]')?k:start);
  }
  s.addEventListener('click',function(e){
    var t=e.target.closest('.typ button'),c=e.target.closest('.wyb,.cz'),k=c&&c.getAttribute('data-cz');
    if(!t&&!(k&&s.querySelector('.opis[data-cz="'+k+'"]')))return;
    if(o){o.disconnect();o=null}
    s.querySelector('.opisy').setAttribute('aria-live','polite');
    if(t){if(!s.getAttribute('data-akt'))akt(start);typ(t.getAttribute('data-typ'))}else akt(k);
  });
  if('IntersectionObserver' in window){
    s.setAttribute('data-akt','');
    o=new IntersectionObserver(function(w){if(w[0].isIntersecting){o.disconnect();o=null;akt(start)}},{threshold:.45});
    o.observe(s.querySelector('.schemat'));
  }else akt(start);
})();
