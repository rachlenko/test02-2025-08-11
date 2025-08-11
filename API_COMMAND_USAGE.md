# API Request Console Command

## Overview

The `api:request` command allows you to make POST requests to any URL with support for both API version 1 and version 2 formats. The command automatically creates Order records in your database based on the request data.

## Command Signature

```bash
php artisan api:request {url} {--api-version=1} {--data=}
```

## Parameters

- `url` - The URL to send the POST request to
- `--api-version` - API version format (1 or 2), defaults to 1
- `--data` - JSON data to send in the request body

## API Version Formats

### Version 1 (Simple Format)
```json
{
    "customer_name": "John Doe",
    "customer_nif": "123456789",
    "currency": "EUR",
    "items": [
        {
            "sku": "ABC-123",
            "qty": 2,
            "unit_price": 75.00
        }
    ]
}
```

### Version 2 (JSON:API Format)
```json
{
    "data": {
        "type": "orders",
        "attributes": {
            "customer": {
                "name": "Jane Doe",
                "nif": "987654321"
            },
            "summary": {
                "currency": "USD"
            },
            "lines": [
                {
                    "sku": "DEF-456",
                    "qty": 1,
                    "price": 150.00
                }
            ]
        }
    }
}
```

## Usage Examples

### Example 1: V1 API Request
```bash
php artisan api:request https://example.com/api/v1/posts --api-version=1 --data='{"customer_name":"John Doe","customer_nif":"123456789","currency":"EUR","items":[{"sku":"ABC-123","qty":2,"unit_price":75.00}]}'
```

### Example 2: V2 API Request
```bash
php artisan api:request https://example.com/api/v2/posts --api-version=2 --data='{"data":{"type":"orders","attributes":{"customer":{"name":"Jane Doe","nif":"987654321"},"summary":{"currency":"USD"},"lines":[{"sku":"DEF-456","qty":1,"price":150.00}]}}}'
```

### Example 3: Testing with httpbin.org
```bash
php artisan api:request https://httpbin.org/post --api-version=1 --data='{"customer_name":"Test User","currency":"EUR","items":[]}'
```

### Example 4: Local API Testing (if server is running)
```bash
# Start your Laravel server first
php artisan serve

# Then test V1 endpoint
php artisan api:request http://localhost:8000/api/v1/order --api-version=1 --data='{"customer_name":"Local Test","currency":"EUR","items":[{"sku":"LOCAL-001","qty":1,"unit_price":100.00}]}'

# Test V2 endpoint  
php artisan api:request http://localhost:8000/api/v2/order --api-version=2 --data='{"data":{"type":"orders","attributes":{"customer":{"name":"Local Test V2","nif":"111111111"},"summary":{"currency":"USD"},"lines":[{"sku":"LOCAL-002","qty":2,"price":50.00}]}}}'
```

### Example 5: Request without data (uses defaults)
```bash
php artisan api:request https://httpbin.org/post --api-version=1
```

## Database Integration

When a request is successful, the command automatically creates an Order record with:
- Customer information extracted from the request data
- Items/lines converted to the internal items format  
- Calculated total based on items
- Auto-generated order number and UUID
- Status set to 'created'

## Default Values

When data is missing, the command uses these defaults:
- `customer_name`: "API Request User"
- `customer_nif`: "000000000"  
- `currency`: "EUR"
- `items`: []

## Error Handling

The command handles:
- Invalid API versions (must be 1 or 2)
- Invalid JSON data
- Network/HTTP errors
- Failed order creation

## Testing

Run the comprehensive test suite:
```bash
./vendor/bin/phpunit tests/Feature/MakeApiRequestOrderTest.php
```

## Output

The command displays:
- Request URL and API version
- Request data (formatted JSON)
- Response status and execution time
- Response data (formatted JSON)
- Success message with created order ID and number