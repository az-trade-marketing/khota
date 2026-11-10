#!/bin/bash
set -u
[ -f /home/nasser/.secrets/claude-oauth.env ] && . /home/nasser/.secrets/claude-oauth.env
PROJECT_DIR="/home/test.khota.app/app"
LOG="$PROJECT_DIR/storage/logs/supervisor.log"
KICKOFF="$PROJECT_DIR/docs/KICKOFF-PROMPT.md"
RESUME_PROMPT="Read docs/AUTOPILOT-PROTOCOL.md then RESUME.md then docs/BUILD-PLAN.md. Continue from the exact point RESUME.md describes (or the first unchecked BUILD-PLAN item). Full autonomy per the protocol — no questions."
export PATH="$PATH:/home/nasser/.npm-global/bin:/usr/local/bin"
mkdir -p "$PROJECT_DIR/storage/logs"; cd "$PROJECT_DIR" || exit 1
ts(){ date '+%F %T'; }; log(){ echo "[$(ts)] $*" | tee -a "$LOG"; }
MODEL="${CLAUDE_MODEL:-claude-opus-5-5}"   # executor model (Nasser: Opus 5.5)
FAILS=0
log "=== SUPERVISOR v2 START (model: $MODEL) ==="
while true; do
  [ -f ALL_DONE.flag ] && { log "ALL_DONE — read HANDOVER.md"; break; }
  for M in 1 2 3 4 5; do
    if [ -f "MILESTONE_${M}.flag" ] && [ ! -f ".milestone_${M}.notified" ]; then
      log "PHASE ${M} COMPLETE — see HANDOVER-PHASE-${M}.md (work continues)"; touch ".milestone_${M}.notified"
    fi
  done
  [ -f PAUSE.flag ] && { log "paused"; sleep 300; continue; }
  OUT=$(mktemp); START=$(date +%s)
  if [ ! -f .autopilot_started ]; then
    log "FIRST RUN"; touch .autopilot_started
    claude --model "$MODEL" --strict-mcp-config --dangerously-skip-permissions -p "$(cat "$KICKOFF")" >"$OUT" 2>&1; RC=$?
  elif [ "$FAILS" -ge 2 ]; then
    log "RESUME (fresh session — continue mode failed ${FAILS}x)"
    claude --model "$MODEL" --strict-mcp-config --dangerously-skip-permissions -p "$RESUME_PROMPT" >"$OUT" 2>&1; RC=$?
  else
    log "RESUME (continue)"; claude --model "$MODEL" --strict-mcp-config --dangerously-skip-permissions -c -p "$RESUME_PROMPT" >"$OUT" 2>&1; RC=$?
  fi
  DUR=$(( $(date +%s) - START )); cat "$OUT" >> "$LOG"; log "exited rc=$RC after ${DUR}s"
  if [ $RC -ne 0 ] || [ $DUR -lt 45 ]; then
    FAILS=$((FAILS+1)); log "FAIL #$FAILS — last output: $(tail -c 400 "$OUT" | tr '\n' ' ')"
    if grep -qiE "specified API usage limits|regain access on" "$OUT"; then
      log "API KEY SPEND LIMIT — switch to the subscription login, then restart"; sleep 3600
    elif grep -qiE "usage limit|rate limit|quota|resets|too many requests|overloaded|429|credit|billing" "$OUT"; then
      log "usage/limit — cooling 3h"; sleep $((3*3600))
    elif grep -qiE "login|log in|unauthorized|authenticat|oauth|session expired|not authenticated|api key" "$OUT"; then
      log "AUTH PROBLEM — run: claude (login) then restart. sleeping 30m"; sleep 1800
    else
      case $FAILS in 1|2) sleep 120;; 3|4) sleep 900;; *) sleep 3600;; esac
    fi
  else FAILS=0; sleep 90; fi
  rm -f "$OUT"
done
