# Order Management API

A Laravel-based REST API for order management with support for multiple API versions (V1 and V2) and JSON:API format.

## 🚀 Quick Start

### Prerequisites
- PHP 8.1 or higher
- Composer
- SQLite (included)

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd test02.2025-08-11
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Set up environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database**
   ```bash
   # SQLite is configured by default
   # Database file will be created at database/database.sqlite
   ```

5. **Run migrations**
   ```bash
   php artisan migrate
   ```

6. **Start the server**
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```

## 🧪 Testing the API

### V1 API - Simple JSON Format

**Endpoint:** `POST /api/v1/order`

**Request:**
```bash
curl -X POST http://127.0.0.1:8000/api/v1/order \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "João Almeida",
    "customer_nif": "504321123",
    "currency": "EUR",
    "items": [
      { "sku": "PEN-16GB", "qty": 3, "unit_price": 9.90 },
      { "sku": "NOTE-A5", "qty": 10, "unit_price": 12.00 }
    ]
  }'
```

**Response:**
```json
{
  "data": {
    "uuid": "e3d4b1d2-97db-4e5d-a7f5-7c9f7b1c2e10",
    "number": "ORD-2025-00001",
    "status": "created",
    "total": "199.90",
    "currency": "EUR",
    "created_at": "2025-07-22T14:12:09Z"
  }
}
```

### V2 API - JSON:API Format

**Endpoint:** `POST /api/v2/order`

**Request:**
```bash
curl -X POST http://127.0.0.1:8000/api/v2/order \
  -H "Content-Type: application/json" \
  -d '{
    "data": {
      "type": "orders",
      "attributes": {
        "customer": {
          "name": "João Almeida",
          "nif": "504321123"
        },
        "summary": {
          "currency": "EUR"
        },
        "lines": [
          { "sku": "PEN-16GB", "qty": 3, "price": 9.90 },
          { "sku": "NOTE-A5", "qty": 10, "price": 12.00 }
        ]
      }
    }
  }'
```

**Response:**
```json
{
  "links": {
    "self": "http://127.0.0.1:8000/api/v2/order/ORD-2025-00001"
  },
  "data": {
    "type": "orders",
    "id": "ORD-2025-00001",
    "attributes": {
      "uuid": "e3d4b1d2-97db-4e5d-a7f5-7c9f7b1c2e10",
      "status": "created",
      "currency": "EUR",
      "total": "199.90",
      "created_at": "2025-07-22T14:12:09Z"
    }
  }
}
```

## 🛠️ Development Tools

### Generate Fake Data

Create test orders using the Faker library:

```bash
# Create 10 orders with V1 format
php artisan create:fake-orders 10 --v1

# Create 10 orders with V2 format  
php artisan create:fake-orders 10 --v2

# Create 5 orders (defaults to V1)
php artisan create:fake-orders 5
```

### Database Inspection

Check the database directly:

```bash
# View all orders
sqlite3 database/database.sqlite "SELECT * FROM orders;"

# View order items (stored as JSON)
sqlite3 database/database.sqlite "SELECT id, number, customer_name, total, items FROM orders;"

# Count total orders
sqlite3 database/database.sqlite "SELECT COUNT(*) FROM orders;"
```

## 🏗️ Architecture & Design

### Data Model

**Merged Order Model:**
- Single `orders` table with embedded JSON items
- Automatic UUID generation and order numbering
- Automatic total calculation from items
- JSON storage for flexibility and performance

**Database Schema:**
```sql
orders:
  - id (primary key)
  - uuid (unique identifier)
  - number (auto-generated: ORD-YYYY-NNNNN)
  - customer_name
  - customer_nif
  - total (auto-calculated from items)
  - currency
  - status
  - items (JSON array)
  - created_at, updated_at
```

### API Design

**V1 API (Simple JSON):**
- Traditional REST format
- Direct field mapping
- Simple validation at database layer
- Automatic total calculation

**V2 API (JSON:API):**
- JSON:API specification compliance
- Nested data structure
- Self-referencing links
- Same underlying data model

### Key Design Decisions

1. **Merged Model Approach:**
   - Eliminated separate `order_items` table
   - Items stored as JSON in `orders.items` column
   - Atomic operations (order + items in single transaction)
   - Automatic total calculation

2. **Database Layer Validation:**
   - Validation handled at database constraints
   - No application-level validation as requested
   - Error handling with "database unavailable" message

3. **Multiple API Versions:**
   - V1: Simple, direct JSON format
   - V2: JSON:API specification format
   - Same underlying data model
   - Backward compatibility maintained

4. **Error Handling:**
   - Database errors return "This database currently unavailable"
   - Transaction rollback on failures
   - Consistent error response format

5. **Performance Optimizations:**
   - No JOIN queries needed
   - Single table operations
   - JSON storage for flexible item attributes
   - Automatic calculations reduce application logic

### File Structure

```
app/
├── Http/Controllers/Api/
│   ├── V1/PostsController.php    # V1 API endpoint
│   └── V2/PostsController.php    # V2 API endpoint
├── Models/
│   └── Order.php                 # Merged Order model
└── Console/Commands/
    └── CreateFakeOrders.php      # Faker data generator

database/
├── database.sqlite               # SQLite database
└── migrations/                   # Database migrations

routes/
├── api.php                       # Main API routes
├── api_v1.php                    # V1 routes
└── api_v2.php                    # V2 routes
```

## 🔧 Configuration

### Environment Variables

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### Routes

- `POST /api/v1/order` - Create order (V1 format)
- `POST /api/v2/order` - Create order (V2 format)

## 🚨 Error Handling

The API returns consistent error responses:

```json
{
  "error": "This database currently unavailable"
}
```

This occurs when:
- Database connection fails
- Validation fails at database level
- Transaction rollback occurs

## 📊 Database Verification

After creating orders, verify the data:

```bash
# Check order count
sqlite3 database/database.sqlite "SELECT COUNT(*) FROM orders;"

# View recent orders with items
sqlite3 database/database.sqlite "SELECT number, customer_name, total, items FROM orders ORDER BY id DESC LIMIT 5;"
```

## 🎯 Features

- ✅ Multiple API versions (V1 & V2)
- ✅ JSON:API specification support
- ✅ Automatic UUID generation
- ✅ Automatic order numbering
- ✅ Automatic total calculation
- ✅ Database layer validation
- ✅ Transaction safety
- ✅ Faker data generation
- ✅ SQLite database (portable)
- ✅ Error handling
- ✅ Merged data model

---

**Built with Laravel 11 and SQLite**
