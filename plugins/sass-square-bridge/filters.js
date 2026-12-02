document.addEventListener('click', function(e) {
 const button=e.target.closest('[data-square-filter]'); if(!button)return;
 const menu=button.closest('.sass-menu'); if(!menu)return;
 menu.querySelectorAll('[data-square-filter]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
 menu.querySelectorAll('[data-square-categories]').forEach(card=>{card.hidden=!!button.dataset.squareFilter&&!JSON.parse(card.dataset.squareCategories).includes(button.dataset.squareFilter);});
});
