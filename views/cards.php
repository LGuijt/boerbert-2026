<style>
  /* anders rekken ingeklapte cards mee met de hoogste in de rij */
  .grid, .card-grid { align-items: start; }

  .card-toggle {
    display: flex;
    align-items: center;
    gap: 1em;
    width: 100%;
    min-height: 44px;
    padding: 0;
    border: 0;
    background: none;
    color: inherit;
    font: inherit;
    text-align: left;
    cursor: pointer;
  }
  .card-toggle::after { content: "▾"; margin-left: auto; }
  .card.collapsed .card-toggle::after { content: "▸"; }

  .card-head:has(h3), h3.card-head { margin: 0; }
  .card-head h3 { flex: 1; margin: 0; }
  .card.collapsed > :not(.card-head) { display: none; }
</style>

<script>
  (function () {
    var form = document.currentScript.closest('form');

    form.querySelectorAll('.card').forEach(function (card) {
      var head = card.querySelector(':scope > h3, :scope > .card-kop');
      if (!head) return;
      var title = head.matches('h3') ? head : head.querySelector('h3');
      if (!title) return;

      // cijfers eruit, zodat een teller in de titel de sleutel niet verandert
      var key = 'card:' + title.textContent.replace(/\d+/g, '').trim();

      var button = document.createElement('button');
      button.type = 'button'; // anders verstuurt hij het formulier
      button.className = 'card-toggle';
      while (title.firstChild) button.appendChild(title.firstChild);
      title.appendChild(button);
      head.classList.add('card-head');

      function set(collapsed) {
        card.classList.toggle('collapsed', collapsed);
        button.setAttribute('aria-expanded', !collapsed);
      }

      var saved = false;
      try { saved = localStorage.getItem(key) === '1'; } catch (e) {}
      set(saved);

      button.addEventListener('click', function () {
        var collapsed = !card.classList.contains('collapsed');
        set(collapsed);
        try { localStorage.setItem(key, collapsed ? '1' : '0'); } catch (e) {}
      });

      // ongeldig veld in een dichte card: openklappen
      card.addEventListener('invalid', function () { set(false); }, true);
    });
  })();
</script>
