"""Run against a fresh local demo database. Creates orders and consumes stock."""
import re
import sys
import uuid
from urllib.parse import urlparse

import requests

base = sys.argv[1].rstrip("/") + "/"
if urlparse(base).hostname not in ("localhost", "127.0.0.1"):
    raise SystemExit("Use a disposable localhost store.")


def session():
    client = requests.Session()
    home = client.get(base, timeout=10)
    home.raise_for_status()
    client.headers["X-CSRF-Token"] = re.search(
        'name="csrf" content="([^"]+)"', home.text
    )[1]
    return client


def post(client, path, **data):
    response = client.post(base + path, data=data, timeout=10)
    response.raise_for_status()
    assert "Fatal error" not in response.text
    return response.text


def cart(client, action="add", **data):
    response = client.post(base + "cart_action.php", data=dict(action=action, **data), timeout=10)
    response.raise_for_status()
    return response.json()


member, guest = session(), session()
username = "demo" + uuid.uuid4().hex[:8]
password = uuid.uuid4().hex
email = username + "@example.test"
assert "LOGOUT" in post(member, "auth.php", register=1, username=username,
                        email=email, password=password, confirm_password=password)
post(member, "index.php", logout=1)
member = session()
assert "LOGOUT" in post(member, "auth.php", login=1, identifier=email, password=password)
assert not cart(member, product_id=1, size="ZZ")["success"]
assert cart(member, product_id=1, size="M", quantity=2)["total_fmt"] == "89.98 TND"
delivery = dict(place_order=1, customer_name="Demo Customer", customer_phone="22 123 456",
                customer_address="Sample street", customer_city="Tunis")
receipt = post(member, "checkout.php", **delivery)
assert "ORDER PLACED!" in receipt and "89.98 TND" in receipt
assert cart(guest, product_id=1, size="M")["cart_count"] == 1
assert cart(guest, "update_qty", item_key="1_M", quantity=5)["cart_count"] == 5
assert cart(guest, "remove", item_key="1_M")["cart_count"] == 0
assert "2 item(s)" in member.get(base + "order_success.php", timeout=10).text
assert cart(guest, product_id=2, size="L", quantity=9)["delivery_fee"] == 0
assert "ORDER PLACED!" in post(guest, "checkout.php", **delivery)
print("PASS: member and guest checkout, cart isolation and delivery fees")
