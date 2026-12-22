# PayyFor

অ্যাড অ্যাকাউন্ট ফান্ডিং-এর হিসাব রাখার Laravel অ্যাপ। তিন ধরনের লগইন: admin, client, vendor।

## কে কী দেখে

| | কার্ড নম্বর | রেট | নাম |
|---|---|---|---|
| Admin | পুরো | buying ও selling | সবার |
| Vendor | পুরো (শুধু নিজের এন্ট্রি) | শুধু buying | ক্লায়েন্টের নাম দেখে না |
| Client | শেষ ৪ ডিজিট | শুধু selling | ভেন্ডরের নাম দেখে না |

CVV ও মেয়াদ রাখা হয় না। কার্ড নম্বর `APP_KEY` দিয়ে encrypted থাকে। **`APP_KEY` হারালে বা বদলালে আগের কার্ড নম্বর আর পড়া যাবে না, তাই আলাদা করে ব্যাকআপ রাখুন।**

## হিসাবের নিয়ম

- বিল = ডলার × রেট। `cancelled` এন্ট্রি বিলে ধরা হয় না, `pending` ধরা হয়।
- buying rate না বসানো পর্যন্ত এন্ট্রিটা ভেন্ডরের due-তে যোগ হয় না।
- due = বিল − পেমেন্ট।

## সার্ভারে বসানো (PHP 8.3+, MySQL)

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
# .env এ DB_*, MAIL_*, APP_URL বসান; APP_ENV=production, APP_DEBUG=false
php artisan migrate --force
php artisan payyfor:admin you@example.com "Your Name"
```

ডোমেইনের document root দিন `public/` ফোল্ডারে। ইমেইল পাঠাতে `MAIL_MAILER=smtp` করতে হবে।

## টেস্ট

```bash
composer install
php artisan test
```
