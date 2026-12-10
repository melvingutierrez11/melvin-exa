<section class="security-wrap">
  <div class="security-heading"><div><p class="security-eyebrow">Administración de seguridad</p><h1>Funciones por rol</h1><p>Asigne funciones a los roles o inactive una asignación existente.</p></div></div>
  {{if hasError}}<div class="security-alert">{{error}}</div>{{endif hasError}}
  {{if saved}}<div class="security-success">La operación se realizó correctamente.</div>{{endif saved}}
  {{if hasRoles}}
  <div class="security-panel">
    <h2>1. Seleccionar rol</h2>
    <form method="get" action="index.php" class="security-inline-form">
      <input type="hidden" name="page" value="Security_RoleFunctions">
      <label for="rolescod">Rol del sistema</label>
      <select id="rolescod" name="rolescod" onchange="this.form.submit()">{{foreach roles}}<option value="{{rolescod}}" {{selected}}>{{roleLabel}}</option>{{endfor roles}}</select>
      <button type="submit" class="security-button">Consultar</button>
    </form>
  </div>
  {{if hasRole}}
  <div class="security-panel">
    <h2>2. Asignar una función</h2>
    {{if hasAvailableFeatures}}
    <form method="post" action="index.php?page=Security_RoleFunctions" class="security-inline-form">
      <input type="hidden" name="token" value="{{token}}"><input type="hidden" name="rolescod" value="{{rolescod}}"><input type="hidden" name="action" value="assign">
      <label for="fncod">Función disponible</label>
      <select id="fncod" name="fncod" required>{{foreach availableFeatures}}<option value="{{fncod}}">{{fndsc}} ({{fncod}}) — {{fntyp}}</option>{{endfor availableFeatures}}</select>
      <button type="submit" class="security-button">Asignar función</button>
    </form>
    {{endif hasAvailableFeatures}}
    {{ifnot hasAvailableFeatures}}<p class="security-muted">No hay más funciones activas disponibles para asignar a este rol.</p>{{endifnot hasAvailableFeatures}}
  </div>
  <div class="security-panel">
    <h2>3. Funciones asignadas</h2>
    <div class="security-table-wrap"><table class="security-table"><thead><tr><th>Código</th><th>Descripción</th><th>Tipo</th><th>Estado de asignación</th><th>Acción</th></tr></thead><tbody>
      {{foreach assignments}}
      <tr><td>{{fncod}}</td><td>{{fndsc}}</td><td>{{fntyp}}</td><td><span class="{{statusClass}}">{{statusText}}</span></td><td><form method="post" action="index.php?page=Security_RoleFunctions" class="security-action-form"><input type="hidden" name="token" value="{{~token}}"><input type="hidden" name="rolescod" value="{{~rolescod}}"><input type="hidden" name="fncod" value="{{fncod}}"><input type="hidden" name="action" value="status"><input type="hidden" name="newStatus" value="{{newStatus}}"><button class="security-button {{statusClass}}-button" type="submit">{{actionLabel}}</button></form></td></tr>
      {{endfor assignments}}
    </tbody></table></div>
    {{ifnot hasAssignments}}<p class="security-muted">Este rol todavía no tiene funciones asignadas.</p>{{endifnot hasAssignments}}
  </div>
  {{endif hasRole}}
  {{endif hasRoles}}
  {{ifnot hasRoles}}<div class="security-panel"><p class="security-muted">No hay roles registrados en la tabla roles.</p></div>{{endifnot hasRoles}}
</section>
