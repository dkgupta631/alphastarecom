{{-- AlphaStarEcom page loader: shows a progress bar + spinner when a page takes time to open. Display only; does not change any behaviour. --}}
<style>
#khb-loader{position:fixed;inset:0;z-index:2147483000;pointer-events:none;opacity:0;visibility:hidden;transition:opacity .2s ease}
#khb-loader.khb-on{opacity:1;visibility:visible;pointer-events:auto;cursor:progress}
#khb-loader .khb-bar{position:fixed;top:0;left:0;height:3px;width:0;background:var(--primary-color,var(--as-gold));box-shadow:0 0 8px var(--primary-color,rgba(14, 14, 14, 1))}
#khb-loader.khb-on .khb-bar{animation:khbBar 8s cubic-bezier(.1,.6,.2,1) forwards}
#khb-loader .khb-veil{position:fixed;inset:0;background:rgba(255,255,255,.55);opacity:0;transition:opacity .25s ease .35s}
#khb-loader.khb-on .khb-veil{opacity:1}
#khb-loader .khb-box{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);display:flex;flex-direction:column;align-items:center;gap:12px;opacity:0;transition:opacity .25s ease .35s}
#khb-loader.khb-on .khb-box{opacity:1}
#khb-loader .khb-spin{width:46px;height:46px;border-radius:50%;border:4px solid rgba(0,0,0,.08);border-top-color:var(--primary-color,var(--as-gold));animation:khbSpin .8s linear infinite}
#khb-loader .khb-txt{font:500 14px/1.2 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#333;background:#fff;padding:6px 14px;border-radius:20px;box-shadow:0 2px 10px rgba(0,0,0,.08)}
@keyframes khbSpin{to{transform:rotate(360deg)}}
@keyframes khbBar{0%{width:0}20%{width:35%}50%{width:65%}100%{width:92%}}
@media (prefers-reduced-motion:reduce){#khb-loader .khb-spin{animation-duration:2s}#khb-loader.khb-on .khb-bar{animation:none;width:70%}}
</style>
<script>
(function(){
  var el, timer, safety;
  function make(){
    if (el) return el;
    el = document.createElement('div'); el.id = 'khb-loader'; el.setAttribute('aria-hidden','true');
    el.innerHTML = '<div class="khb-bar"></div><div class="khb-veil"></div><div class="khb-box"><div class="khb-spin"></div><div class="khb-txt">Loading…</div></div>';
    (document.body || document.documentElement).appendChild(el); return el;
  }
  function show(){
    clearTimeout(timer); clearTimeout(safety);
    timer = setTimeout(function(){ make().classList.add('khb-on'); }, 150);
    safety = setTimeout(hide, 20000);
  }
  function hide(){ clearTimeout(timer); clearTimeout(safety); if (el) el.classList.remove('khb-on'); }
  window.KHBLoader = { show: show, hide: hide };

  // Link clicks: only normal same-site page navigations. Runs after all other click handlers,
  // so anything handled by JS (add to cart, filters, popups, tabs) is left alone.
  document.addEventListener('click', function(e){
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || a.hasAttribute('download') || a.hasAttribute('data-no-loader')) return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-toggle')) return;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel|sms|whatsapp|viber|tg):/i.test(href)) return;
    var url; try { url = new URL(a.href, location.href); } catch (x) { return; }
    if (url.origin !== location.origin) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
    if (/\.(pdf|zip|jpe?g|png|gif|webp|svg|csv|xlsx?|docx?)$/i.test(url.pathname)) return;
    setTimeout(function(){ if (!e.defaultPrevented) show(); }, 0);
  }, false);

  // Normal form submits (search, login, checkout). AJAX forms call preventDefault and are skipped.
  document.addEventListener('submit', function(e){
    var f = e.target;
    if (e.defaultPrevented || !f || f.hasAttribute('data-no-loader')) return;
    if (f.target && f.target !== '_self') return;
    setTimeout(function(){ if (!e.defaultPrevented) show(); }, 0);
  }, false);

  // Hide again when the page is shown (incl. Back button) or navigation is cancelled.
  window.addEventListener('pageshow', hide);
  window.addEventListener('pagehide', function(){ clearTimeout(safety); });
  document.addEventListener('visibilitychange', function(){ if (document.visibilityState === 'visible' && el && el.classList.contains('khb-on')) { clearTimeout(safety); safety = setTimeout(hide, 20000); } });
})();
</script>