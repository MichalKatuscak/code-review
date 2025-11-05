# Testing Guide

## Přehled

AutoReview AI obsahuje kompletní test suite pokrývající unit a integrační testy.

## Spuštění testů

```bash
# Všechny testy
vendor/bin/phpunit tests/

# Pouze unit testy
vendor/bin/phpunit tests/Unit/

# Pouze integrační testy
vendor/bin/phpunit tests/Integration/
```

## Struktura testů

```
tests/
├── bootstrap.php         # Test bootstrap
├── Unit/                 # Unit testy
│   ├── ConfigTest.php   # Config systém
│   └── ModelTest.php    # Databázové modely
└── Integration/          # Integrační testy
    └── ApplicationTest.php  # End-to-end workflow
```

## Test Coverage

### Unit Testy

**ConfigTest (3 testy)**
- Načítání konfigurace
- Výchozí hodnoty
- Environment proměnné

**ModelTest (5 testů)**
- CRUD operace
- Vztahy mezi modely
- Šifrování/dešifrování tokenů
- Vyhledávání podle různých kritérií

### Integrační Testy

**ApplicationTest (3 testy)**
- **testCompleteWorkflow**: Kompletní flow od vytvoření uživatele po review
- **testJobQueueFunctionality**: Job queue management
- **testJobRetryLogic**: Retry mechanismus při selhání

## Opravené chyby během testování

### 1. getallheaders() v CLI módu
**Problém**: Funkce `getallheaders()` není dostupná v CLI prostředí
**Řešení**: Implementována fallback metoda `getAllHeaders()` v `AuthService`

```php
private static function getAllHeaders(): array
{
    if (function_exists('getallheaders')) {
        return getallheaders();
    }

    // Fallback pro CLI
    $headers = [];
    foreach ($_SERVER as $name => $value) {
        if (substr($name, 0, 5) === 'HTTP_') {
            $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($name, 5)))));
            $headers[$header] = $value;
        }
    }
    return $headers;
}
```

### 2. updated_at sloupec v Model.php
**Problém**: Ne všechny tabulky mají `updated_at` sloupec
**Řešení**: Podmíněné nastavení `updated_at` pouze pokud sloupec existuje

```php
if (array_key_exists('updated_at', $this->attributes) || in_array('updated_at', static::$fillable)) {
    $this->attributes['updated_at'] = date('Y-m-d H:i:s');
}
```

### 3. Database singleton pro testy
**Problém**: Testy sdílely produkční databázi místo in-memory
**Řešení**: Přidána metoda `Database::reset()` a cleanup v `setUp()`

## Psaní nových testů

### Unit test šablona

```php
<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Config\Database;

class MyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Database::getInstance();
    }

    public function testSomething(): void
    {
        // Arrange
        // Act
        // Assert
        $this->assertTrue(true);
    }
}
```

### Integrační test šablona

```php
<?php

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Config\Database;

class MyIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::getInstance();

        // Clean tables
        $db->exec('DELETE FROM jobs');
        $db->exec('DELETE FROM users');
    }

    public function testWorkflow(): void
    {
        // Test kompletního workflow
        $this->assertTrue(true);
    }
}
```

## CI/CD

Pro budoucí integraci s CI/CD:

```yaml
# .github/workflows/tests.yml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Install dependencies
        run: composer install
      - name: Run tests
        run: vendor/bin/phpunit tests/
```

## Best Practices

1. **Čistá databáze**: Každý test by měl začínat s čistou databází
2. **Izolace**: Testy nesmí záviset na pořadí spouštění
3. **Rychlost**: Unit testy by měly být rychlé (<100ms)
4. **Pokrytí**: Každá nová funkce by měla mít testy
5. **Assert first**: Vždy napište test před implementací (TDD)

## Troubleshooting

### Testy selhávají kvůli chybějící databázi
```bash
php scripts/init-db.php
```

### PDO chyby
Zkontrolujte že máte nainstalované PHP extensions:
```bash
php -m | grep -E "(pdo|sqlite)"
```

### Timeouty
Pro pomalé testy zvyšte timeout v `phpunit.xml`:
```xml
<phpunit ... defaultTimeLimit="10">
```
