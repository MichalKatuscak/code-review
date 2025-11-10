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

# Use Claude CLI
# Note: claude command expects the prompt as an argument
claude "$PROMPT"
