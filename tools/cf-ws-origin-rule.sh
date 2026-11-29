#!/usr/bin/env bash
# Crea (o deja como está) la Origin Rule de Cloudflare que manda ws.pascualmg.dev al puerto 8001,
# donde escucha el WebSocket del chat. Idempotente: si ya existe una regla para ese host, no duplica.
#
# Uso:  CF_TOKEN_FILE=/ruta/al/token tools/cf-ws-origin-rule.sh              (API token, Bearer)
#       CF_EMAIL=tu@email CF_TOKEN_FILE=/ruta/a/la/key tools/cf-ws-origin-rule.sh  (Global API Key)
#       (la credencial se lee del fichero y NUNCA se imprime)
set -euo pipefail

ZONE_NAME="pascualmg.dev"
HOST="ws.pascualmg.dev"
PORT=8001
: "${CF_TOKEN_FILE:?Pon CF_TOKEN_FILE=/ruta/al/fichero/del/token}"
TOKEN="$(tr -d '[:space:]' < "$CF_TOKEN_FILE")"
API="https://api.cloudflare.com/client/v4"
if [ -n "${CF_EMAIL:-}" ]; then
  cf() { curl -sS -H "X-Auth-Email: ${CF_EMAIL}" -H "X-Auth-Key: ${TOKEN}" -H "Content-Type: application/json" "$@"; }
else
  cf() { curl -sS -H "Authorization: Bearer ${TOKEN}" -H "Content-Type: application/json" "$@"; }
fi

ZONE_ID="$(cf "$API/zones?name=$ZONE_NAME" | jq -r '.result[0].id // empty')"
[ -n "$ZONE_ID" ] || { echo "No encuentro la zona $ZONE_NAME:"; cf "$API/zones?name=$ZONE_NAME" | jq -c '.errors'; exit 1; }
echo "Zona $ZONE_NAME encontrada"

EP="$API/zones/$ZONE_ID/rulesets/phases/http_request_origin/entrypoint"
CURRENT="$(cf "$EP")"
RULES="$(echo "$CURRENT" | jq '[.result.rules // [] | .[] | {expression, description, action, action_parameters, enabled}]')"

if echo "$RULES" | jq -e --arg h "$HOST" 'any(.[]; .expression | contains($h))' >/dev/null; then
  echo "Ya existe una Origin Rule para $HOST. No toco nada:"
  echo "$RULES" | jq --arg h "$HOST" '.[] | select(.expression | contains($h))'
  exit 0
fi

NEW="$(jq -n --arg h "$HOST" --argjson p "$PORT" '{
  expression: "(http.host eq \"\($h)\")",
  description: "WebSocket del chat: \($h) -> puerto \($p)",
  action: "route",
  action_parameters: { origin: { port: $p } },
  enabled: true
}')"
BODY="$(jq -n --argjson rules "$RULES" --argjson new "$NEW" '{rules: ($rules + [$new])}')"

RES="$(cf -X PUT "$EP" --data "$BODY")"
if echo "$RES" | jq -e '.success' >/dev/null; then
  echo "Origin Rule creada: $HOST -> puerto $PORT"
else
  echo "Cloudflare dijo que no:"; echo "$RES" | jq '.errors'
  exit 1
fi
