#!/bin/bash
# Claude Code CLI Wrapper
# This script allows using Claude Code subscription for code reviews

PROMPT_FILE="$1"

if [ -z "$PROMPT_FILE" ]; then
    echo "Usage: $0 <prompt-file>" >&2
    exit 1
fi

if [ ! -f "$PROMPT_FILE" ]; then
    echo "Error: Prompt file not found: $PROMPT_FILE" >&2
    exit 1
fi

# Read the prompt
PROMPT=$(cat "$PROMPT_FILE")

# Use Claude Code CLI in non-interactive mode
# --print: non-interactive mode
# --output-format json: structured output
# --tools "": disable all tools (we don't want Claude to modify files)
# --dangerously-skip-permissions: skip permission dialogs for automation
CLAUDE_OUTPUT=$(/home/michal/.nvm/versions/node/v22.15.0/bin/claude \
    --print \
    --output-format json \
    --tools "" \
    --dangerously-skip-permissions \
    "$PROMPT" 2>&1)

EXIT_CODE=$?

if [ $EXIT_CODE -ne 0 ]; then
    echo "Error: Claude CLI failed with exit code $EXIT_CODE" >&2
    echo "$CLAUDE_OUTPUT" >&2
    exit $EXIT_CODE
fi

# Extract the "result" field from Claude's JSON output
# Claude CLI returns: {"type":"result", "result": "actual response text", ...}
echo "$CLAUDE_OUTPUT" | python3 -c "
import json
import sys
try:
    data = json.load(sys.stdin)
    # Extract the result field which contains Claude's actual response
    result = data.get('result', '')
    print(result)
except Exception as e:
    print(f'Error parsing Claude output: {e}', file=sys.stderr)
    sys.exit(1)
"

exit $?
