# Claude Code CLI Setup

Aplikace nyní podporuje **Claude Code subscription** místo nutnosti mít API klíč!

## Možnosti konfigurace

### Varianta 1: Claude Code CLI (Doporučeno pro subscription users)

1. **Nastavte wrapper script:**
   ```bash
   # V .env
   CLAUDE_CODE_PATH=./scripts/claude-wrapper.sh
   CLAUDE_API_KEY=
   ```

2. **Upravte `scripts/claude-wrapper.sh`:**

   Máte několik možností:

   **A) Pokud máte 'claude' CLI nástroj:**
   ```bash
   #!/bin/bash
   PROMPT=$(cat "$1")
   claude "$PROMPT"
   ```

   **B) Pokud máte přístup přes session cookie:**
   ```bash
   #!/bin/bash
   PROMPT=$(cat "$1")
   curl -X POST https://claude.ai/api/... \
     -H "Cookie: your_session_cookie" \
     -d "{\"prompt\": \"$PROMPT\"}"
   ```

   **C) Pokud používáte Python script:**
   ```bash
   #!/bin/bash
   python3 /path/to/your/claude_client.py "$1"
   ```

### Varianta 2: Claude API (Pro uživatele s API klíčem)

1. **Získejte API klíč:**
   - Jděte na https://console.anthropic.com/
   - Vytvořte nový API klíč

2. **Nastavte v .env:**
   ```bash
   CLAUDE_API_KEY=sk-ant-api03-...
   CLAUDE_CODE_PATH=
   ```

## Jak aplikace rozhoduje

1. **Zkontroluje** jestli existuje `CLAUDE_CODE_PATH` příkaz
2. **Pokud ano** → použije CLI wrapper
3. **Pokud ne** → pokusí se použít `CLAUDE_API_KEY`
4. **Pokud ani jedno není** → vyhodí chybu

## Test konfigurace

```bash
# Test CLI wrapperu
echo "Test prompt" > /tmp/test-prompt.txt
./scripts/claude-wrapper.sh /tmp/test-prompt.txt

# Měl by vrátit JSON s comments
```

## Simulovaný mód

Ve výchozím stavu wrapper vrací **simulovanou odpověď**:

```json
{
  "summary": "Code review simulation",
  "comments": [{
    "file_path": "general",
    "line_number": 1,
    "severity": "info",
    "comment": "This is a simulated review."
  }]
}
```

To znamená že aplikace **bude fungovat** i bez skutečného Claude přístupu, ale reviews budou "fake".

## Přepínání mezi módy

V `.env` souboru:

```bash
# Použít wrapper (subscription)
CLAUDE_CODE_PATH=./scripts/claude-wrapper.sh
CLAUDE_API_KEY=

# Použít API
CLAUDE_CODE_PATH=
CLAUDE_API_KEY=sk-ant-api03-...

# Použít simulaci (testing)
CLAUDE_CODE_PATH=./scripts/claude-wrapper.sh
CLAUDE_API_KEY=
# (nechte wrapper vrátit fake data)
```

## Integrace s vlastním Claude klientem

Pokud máš vlastní způsob jak volat Claude (např. přes browser extension, Python script, nebo jinou metodu), stačí upravit `scripts/claude-wrapper.sh`:

```bash
#!/bin/bash
PROMPT_FILE="$1"
PROMPT=$(cat "$PROMPT_FILE")

# Tvůj vlastní způsob volání
# Musí vrátit JSON na stdout ve formátu:
# {
#   "summary": "text",
#   "comments": [
#     {
#       "file_path": "path/to/file",
#       "line_number": 42,
#       "severity": "error|warning|info",
#       "comment": "text"
#     }
#   ]
# }

your_claude_client --prompt "$PROMPT" --output json
```

## Troubleshooting

### "Claude Code CLI failed"

```bash
# Zkontroluj že wrapper má execute práva
chmod +x scripts/claude-wrapper.sh

# Zkontroluj že vrací validní JSON
echo "Test" > /tmp/test.txt
./scripts/claude-wrapper.sh /tmp/test.txt | jq .
```

### "Neither Claude Code CLI nor API key is configured"

Znamená že:
1. `CLAUDE_CODE_PATH` neexistuje nebo není executable
2. `CLAUDE_API_KEY` je prázdný nebo "test_api_key"

**Řešení:**
```bash
# Nastav wrapper nebo API
nano .env
# Pak restartuj aplikaci
```

### Wrapper vrací prázdný output

Zkontroluj logy:
```bash
tail -f /tmp/autoreview-worker.log
```

Output by měl obsahovat:
```
Claude Code output: {...
```

## Příklady integrace

### Python client

```python
#!/usr/bin/env python3
# scripts/claude_client.py
import sys
import json

def call_claude(prompt):
    # Tvoje implementace
    # např. přes Selenium, requests s cookies, apod.

    return {
        "summary": "Review completed",
        "comments": [
            {
                "file_path": "example.php",
                "line_number": 10,
                "severity": "warning",
                "comment": "Consider using prepared statements"
            }
        ]
    }

if __name__ == "__main__":
    prompt_file = sys.argv[1]
    with open(prompt_file, 'r') as f:
        prompt = f.read()

    result = call_claude(prompt)
    print(json.dumps(result))
```

### Node.js client

```javascript
#!/usr/bin/env node
// scripts/claude_client.js
const fs = require('fs');

async function callClaude(prompt) {
    // Tvoje implementace

    return {
        summary: "Review completed",
        comments: []
    };
}

const promptFile = process.argv[2];
const prompt = fs.readFileSync(promptFile, 'utf8');

callClaude(prompt).then(result => {
    console.log(JSON.stringify(result));
});
```

## Závěr

Nyní můžeš používat AutoReview AI s:
- ✅ Claude subscription (přes vlastní CLI wrapper)
- ✅ Claude API klíč
- ✅ Simulovaný mód (pro testování bez Claude)

Aplikace se **automaticky přizpůsobí** podle toho co máš nakonfigurované!
