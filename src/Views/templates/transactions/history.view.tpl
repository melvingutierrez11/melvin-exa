<section class="store-cart-wrap">
  <div class="store-heading"><span>MELVINSTORE / CUENTA</span><h1>Mis pedidos</h1><p>Consulta los pedidos y el estado de tus pagos.</p></div>
  {{if hasTransactions}}
  <div class="store-history-list">
    {{foreach transactions}}
    <article class="store-history-item">
      <div><span class="store-kicker">REFERENCIA</span><strong>{{transactionReference}}</strong><small>{{transactionDate}}</small></div>
      <div><span class="store-kicker">TOTAL</span><strong>L {{transactionTotal}}</strong></div>
      <div><span class="store-kicker">ESTADO</span><strong class="{{statusClass}}">{{statusLabel}}</strong></div>
      <a class="store-button store-button-light" href="index.php?page=Transactions_Detail&transactionId={{transactionId}}">Ver detalle</a>
    </article>
    {{endfor transactions}}
  </div>
  {{endif hasTransactions}}
  {{ifnot hasTransactions}}<div class="store-empty"><p>Todavía no tienes compras registradas.</p><a class="store-button" href="index.php?page=Store_Catalog">Ir a la tienda</a></div>{{endifnot hasTransactions}}
</section>
