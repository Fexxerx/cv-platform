#!/usr/bin/env bash
# Prueba rápida de la API REST y la autenticación JWT.
# Uso: ./scripts/probar-api.sh [URL_BASE]   (por defecto http://localhost:8000)
set -u
BASE="${1:-http://localhost:8000}/api"
H=(-H "Accept: application/json" -H "Content-Type: application/json")
ok=0; fail=0
check() { # $1 descripción  $2 esperado  $3 obtenido
  if [ "$2" = "$3" ]; then echo "  OK   $1 ($3)"; ok=$((ok+1)); else echo "  FAIL $1 (esperado $2, obtenido $3)"; fail=$((fail+1)); fi
}
code() { curl -s -o /dev/null -w "%{http_code}" "${H[@]}" "$@"; }
json() { python3 -c "import sys,json;d=json.load(sys.stdin);print($1)"; }

echo "== Endpoints públicos"
check "GET /perfiles"            200 "$(code "$BASE/perfiles")"
check "GET /perfiles/1"          200 "$(code "$BASE/perfiles/1")"
check "GET /perfiles/999 -> 404" 404 "$(code "$BASE/perfiles/999")"
check "GET /cursos?perfil_id=1"  200 "$(code "$BASE/cursos?perfil_id=1")"

echo "== Login"
check "Login con clave incorrecta -> 401" 401 "$(code -X POST "$BASE/login" -d '{"email":"mickechny@cvteam.test","password":"incorrecta"}')"
T=$(curl -s "${H[@]}" -X POST "$BASE/login" -d '{"email":"mickechny@cvteam.test","password":"Mickechny2026!"}' | json 'd["access_token"]')
A=(-H "Authorization: Bearer $T")
check "GET /me con token" 200 "$(code "${A[@]}" "$BASE/me")"
MI_PERFIL=$(curl -s "${H[@]}" "${A[@]}" "$BASE/me" | json 'd["data"]["perfil"]["id"]')
OTRO_PERFIL=$(curl -s "${H[@]}" "$BASE/perfiles" | json "[p['id'] for p in d['data'] if p['id']!=$MI_PERFIL][0]")
OTRO_CURSO=$(curl -s "${H[@]}" "$BASE/cursos?perfil_id=$OTRO_PERFIL" | json 'd["data"][0]["id"]')

echo "== CRUD propio (cursos)"
check "POST /cursos sin token -> 401" 401 "$(code -X POST "$BASE/cursos" -d '{"nombre":"x"}')"
R=$(curl -s "${H[@]}" "${A[@]}" -X POST "$BASE/cursos" -d "{\"nombre\":\"Curso de prueba\",\"horas\":5,\"perfil_id\":$OTRO_PERFIL}")
CID=$(echo "$R" | json 'd["data"]["id"]'); PID=$(echo "$R" | json 'd["data"]["perfil_id"]')
check "POST /cursos ignora perfil_id ajeno del body" "$MI_PERFIL" "$PID"
check "GET /cursos/{id}"                  200 "$(code "$BASE/cursos/$CID")"
check "PUT /cursos/{id} propio"           200 "$(code "${A[@]}" -X PUT "$BASE/cursos/$CID" -d '{"nombre":"Curso editado"}')"
check "POST /habilidades inválida -> 422" 422 "$(code "${A[@]}" -X POST "$BASE/habilidades" -d '{"nombre":"x","nivel":9}')"
check "DELETE /cursos/{id} propio"        200 "$(code "${A[@]}" -X DELETE "$BASE/cursos/$CID")"

echo "== Restricción sobre otros integrantes"
check "PUT curso ajeno -> 403"    403 "$(code "${A[@]}" -X PUT "$BASE/cursos/$OTRO_CURSO" -d '{"nombre":"hack"}')"
check "DELETE curso ajeno -> 403" 403 "$(code "${A[@]}" -X DELETE "$BASE/cursos/$OTRO_CURSO")"
check "PUT perfil ajeno -> 403"   403 "$(code "${A[@]}" -X PUT "$BASE/perfiles/$OTRO_PERFIL" -d '{"nombre_completo":"hack"}')"

echo "== Logout"
check "POST /logout"                     200 "$(code "${A[@]}" -X POST "$BASE/logout")"
check "Token invalidado -> 401"          401 "$(code "${A[@]}" "$BASE/me")"
check "Token falso -> 401"               401 "$(code -H "Authorization: Bearer abc.def.ghi" "$BASE/me")"

echo; echo "Resultado: $ok OK, $fail FAIL"; [ "$fail" -eq 0 ]
