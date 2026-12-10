<section class="fullCenter">
  <form class="grid" method="post" action="index.php?page=sec_profile" autocomplete="on">
    <section class="depth-1 row col-12 col-m-8 offset-m-2 col-xl-6 offset-xl-3"><h1 class="col-12">Mi perfil</h1></section>
    <section class="depth-1 py-5 row col-12 col-m-8 offset-m-2 col-xl-6 offset-xl-3">
      <div class="row"><label class="col-12 col-m-4 flex align-center" for="firstName">Nombre</label><div class="col-12 col-m-8"><input class="width-full" id="firstName" name="firstName" type="text" value="{{firstName}}" maxlength="60" required></div></div>
      <div class="row"><label class="col-12 col-m-4 flex align-center" for="lastName">Apellido</label><div class="col-12 col-m-8"><input class="width-full" id="lastName" name="lastName" type="text" value="{{lastName}}" maxlength="60" required></div></div>
      <div class="row"><label class="col-12 col-m-4 flex align-center" for="email">Correo electrónico</label><div class="col-12 col-m-8"><input class="width-full" id="email" name="email" type="email" value="{{email}}" required></div></div>
      {{if error}}<div class="error col-12 py-2">{{error}}</div>{{endif error}}
      {{if message}}<div class="col-12 py-2">{{message}}</div>{{endif message}}
      <div class="row right flex-end px-4"><button class="primary" type="submit">Guardar cambios</button></div>
    </section>
  </form>
</section>
