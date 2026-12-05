"use strict";
const dictionary = {
    library: ["المكتبة", "Library"],
    catalog: ["الكتب", "Books"],
    login: ["دخول", "Sign in"],
    register: ["تسجيل", "Register"],
    logout: ["خروج", "Sign out"],
    name: ["الاسم", "Name"],
    phone: ["الموبايل مع رمز البلد", "International mobile number"],
    password: ["كلمة المرور", "Password"],
    orders: ["الطلبات", "Orders"],
    favorites: ["المفضلة", "Favorites"],
    notifications: ["الإشعارات", "Notifications"],
    archive: ["السجل", "Archive"],
    profile: ["حسابي", "Profile"],
    save: ["حفظ", "Save"],
    search: ["بحث", "Search"],
    category: ["التصنيف", "Category"],
    all: ["كل التصنيفات", "All categories"],
    title: ["العنوان", "Title"],
    author: ["المؤلف", "Author"],
    quantity: ["الكمية", "Quantity"],
    price: ["السعر", "Price"],
    description: ["الوصف", "Description"],
    addBook: ["إضافة كتاب", "Add book"],
    addCategory: ["إضافة تصنيف", "Add category"],
    details: ["التفاصيل", "Details"],
    favorite: ["حفظ بالمفضلة", "Save favorite"],
    remove: ["إزالة", "Remove"],
    cart: ["طلب استعارة", "Loan request"],
    add: ["إضافة للطلب", "Add to request"],
    due_date: ["موعد الإرجاع", "Due date"],
    location: ["الموقع", "Location"],
    payment_method: ["طريقة الدفع", "Payment method"],
    cash: ["نقداً", "Cash"],
    transfer: ["تحويل", "Transfer"],
    payment_reference: ["مرجع التحويل", "Transfer reference"],
    submit: ["إرسال الطلب", "Submit request"],
    preparing: ["قيد التحضير", "Preparing"],
    shipped: ["تم الإرسال", "Shipped"],
    received: ["مستلمة", "Received"],
    paid: ["مدفوع", "Paid"],
    unpaid: ["غير مدفوع", "Unpaid"],
    returned: ["تم الإرجاع", "Returned"],
    confirmReturn: ["تأكيد الإرجاع", "Confirm return"],
    reports: ["التقارير", "Reports"],
    from: ["من", "From"],
    to: ["إلى", "To"],
    copies: ["النسخ المرسلة", "Copies shipped"],
    total: ["الإجمالي", "Total"],
    new_order: ["طلب استعارة جديد", "New loan request"],
    due_reminder: ["الأيام المتبقية للإرجاع", "Days until return"],
    empty: ["لا توجد نتائج", "No results"],
    more: ["التالي", "Next"],
    ok: ["تم الحفظ", "Saved"],
    previous: ["السابق", "Previous"],
    account: ["الحساب", "Account"],
    inventory: ["إدارة الكتب", "Manage books"],
    categorySearch: ["بحث باسم التصنيف", "Search category names"],
};
const root = document.querySelector("#workspace"),
    nav = document.querySelector("#navigation"),
    feedback = document.querySelector("#feedback");
let lang = localStorage.getItem("libraryLang") || "ar",
    token = sessionStorage.getItem("libraryToken"),
    user = null,
    cart = [],
    current = "catalog";
const t = (k) => dictionary[k]?.[lang === "ar" ? 0 : 1] || k;
function el(tag, text, parent) {
    const n = document.createElement(tag);
    if (text != null) n.textContent = text;
    if (parent) parent.append(n);
    return n;
}
function handle(fn) {
    return async (e) => {
        e?.preventDefault();
        feedback.textContent = "";
        try {
            await fn();
        } catch (err) {
            feedback.textContent = err.message;
        }
    };
}
function button(parent, key, fn) {
    const b = el("button", t(key), parent);
    b.type = "button";
    b.onclick = handle(fn);
    return b;
}
function form(parent, key, fields, action) {
    const f = el("form", null, parent);
    for (const [field, type, value, required = true] of fields) {
        const label = el("label", t(field), f);
        let input;
        if (Array.isArray(type)) {
            input = el("select", null, label);
            for (const [v, s] of type) el("option", s, input).value = v;
        } else {
            input = el("input", null, label);
            input.type = type;
            if (type === "number") input.step = field === "price" ? ".01" : "1";
        }
        input.name = field;
        input.required = required;
        if (value != null) input.value = value;
    }
    el("button", t(key), f);
    f.onsubmit = handle(() => action(Object.fromEntries(new FormData(f))));
    return f;
}
async function api(path, method = "GET", body) {
    const res = await fetch("/api/v1/" + path, {
        method,
        headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
            ...(token ? { Authorization: "Bearer " + token } : {}),
        },
        body: body ? JSON.stringify(body) : undefined,
    });
    if (res.status === 204) return;
    const data = await res.json();
    if (!res.ok)
        throw Error(
            Object.values(data.errors || {})
                .flat()
                .join(" ") || data.message,
        );
    return data;
}
function card(parent, text) {
    const a = el("article", null, parent);
    el("p", text, a);
    return a;
}
async function pages(parent, path, draw, page = 1) {
    const data = await api(
        path + (path.includes("?") ? "&" : "?") + "page=" + page,
    );
    parent.replaceChildren();
    if (!data.data.length) el("p", t("empty"), parent);
    for (const row of data.data) draw(row, parent);
    if (page > 1)
        button(parent, "previous", () => pages(parent, path, draw, page - 1));
    if (page < data.last_page)
        button(parent, "more", () => pages(parent, path, draw, page + 1));
}
async function categories() {
    let rows = [],
        page = 1,
        data;
    do {
        data = await api("categories?page=" + page++);
        rows.push(...data.data);
    } while (page <= data.last_page);
    return rows.map((c) => [c.id, c.name]);
}
async function session(data) {
    user = data.user;
    token = data.token;
    sessionStorage.setItem("libraryToken", token);
    await show("catalog");
}
function account(box) {
    form(
        box,
        "login",
        [
            ["phone", "tel"],
            ["password", "password"],
        ],
        async (d) => session(await api("auth/login", "POST", d)),
    );
    form(
        box,
        "register",
        [
            ["name", "text"],
            ["phone", "tel"],
            ["password", "password"],
        ],
        async (d) => session(await api("auth/register", "POST", d)),
    );
}
function bookRow(book, parent) {
    const a = card(parent, book.title + " · " + book.author);
    button(a, "details", async () => {
        const b = await api("books/" + book.id);
        el(
            "p",
            [
                b.category.name,
                t("quantity") + " " + b.quantity,
                t("price") + " " + b.price,
                b.description,
            ].join("\n"),
            a,
        );
    });
    if (user?.role === "borrower") {
        const saved = current === "favorites";
        button(a, saved ? "remove" : "favorite", async () => {
            await api("favorites/" + book.id, saved ? "DELETE" : "PUT");
            if (saved) await show(current);
            feedback.textContent = t("ok");
        });
        form(
            a,
            "add",
            [
                ["quantity", "number", 1],
                ["due_date", "date"],
            ],
            (d) => {
                if (
                    Number(d.quantity) < 1 ||
                    Number(d.quantity) > book.quantity
                )
                    throw Error(t("quantity"));
                cart = cart.filter((x) => x.book_id !== book.id);
                cart.push({
                    book_id: book.id,
                    title: book.title,
                    quantity: Number(d.quantity),
                    due_date: d.due_date,
                });
                feedback.textContent = t("ok");
            },
        );
    }
}
async function catalog(box) {
    const cats = await categories(),
        list = el("div");
    const matches = el("div");
    form(box, "search", [["categorySearch", "search", "", false]], (d) =>
        pages(
            matches,
            "categories?search=" + encodeURIComponent(d.categorySearch),
            (category, p) =>
                button(p, category.name, () =>
                    pages(list, "books?category_id=" + category.id, bookRow),
                ),
        ),
    );
    box.append(matches);
    form(
        box,
        "search",
        [
            ["search", "search", "", false],
            ["category", [["", t("all")], ...cats], "", false],
        ],
        (d) =>
            pages(
                list,
                "books?" +
                    new URLSearchParams(
                        Object.fromEntries(
                            Object.entries({
                                search: d.search,
                                category_id: d.category,
                            }).filter(([, v]) => v),
                        ),
                    ),
                bookRow,
            ),
    );
    box.append(list);
    await pages(list, "books", bookRow);
}
async function inventory(box) {
    form(box, "addCategory", [["name", "text"]], async (d) => {
        await api("categories", "POST", d);
        await show(current);
    });
    form(
        box,
        "addBook",
        [
            ["title", "text"],
            ["author", "text"],
            ["category", await categories()],
            ["quantity", "number"],
            ["price", "number"],
            ["description", "text"],
        ],
        async (d) => {
            await api("books", "POST", { ...d, category_id: d.category });
            await show("catalog");
        },
    );
}
function checkout(box) {
    for (const line of cart) {
        const a = card(
            box,
            [line.title, line.quantity, line.due_date].join(" · "),
        );
        button(a, "remove", () => {
            cart = cart.filter((x) => x !== line);
            return show("cart");
        });
    }
    if (!cart.length) {
        el("p", t("empty"), box);
        return;
    }
    form(
        box,
        "submit",
        [
            ["location", "text"],
            ["payment_method", ["cash", "transfer"].map((k) => [k, t(k)])],
            ["payment_reference", "text", "", false],
        ],
        async (d) => {
            await api("orders", "POST", {
                ...d,
                items: cart.map(({ title, ...line }) => line),
            });
            cart = [];
            await show("orders");
        },
    );
}
function orderRow(o, parent) {
    const owner = user.role === "owner",
        a = card(
            parent,
            "#" +
                o.id +
                " · " +
                t(o.status) +
                " · " +
                t(o.payment_status) +
                " · " +
                t("total") +
                " " +
                o.total +
                "\n" +
                o.location +
                " · " +
                t(o.payment_method),
        );
    const change = async (type, data) => {
        await api("orders/" + o.id + "/" + type, "PATCH", data);
        await show("orders");
    };
    for (const line of o.items) {
        el(
            "p",
            line.book.title +
                " × " +
                line.quantity +
                " · " +
                line.due_date +
                (line.returned_at ? " · " + t("returned") : ""),
            a,
        );
        if (owner && o.status === "received" && !line.returned_at)
            button(a, "confirmReturn", async () => {
                await api(
                    "orders/" + o.id + "/items/" + line.id + "/return",
                    "POST",
                );
                await show("orders");
            });
    }
    if (owner && o.status === "preparing")
        button(a, "shipped", () => change("status", { status: "shipped" }));
    if (o.status === "shipped")
        button(a, "received", () => change("status", { status: "received" }));
    if (owner) {
        const next = o.payment_status === "paid" ? "unpaid" : "paid";
        button(a, next, () => change("payment", { payment_status: next }));
    }
}
function report(box) {
    const out = el("div");
    form(
        box,
        "reports",
        [
            ["from", "date"],
            ["to", "date"],
        ],
        async (d) => {
            const query = "?" + new URLSearchParams(d);
            const [books, orders] = await Promise.all(
                ["borrowed-books", "orders"].map((k) =>
                    api("reports/" + k + query),
                ),
            );
            out.replaceChildren();
            card(out, t("copies") + " " + books.copies);
            card(
                out,
                t("orders") +
                    " " +
                    orders.total +
                    "\n" +
                    Object.entries(orders.by_status)
                        .map(([k, v]) => t(k) + " " + v)
                        .join(" · "),
            );
        },
    );
    box.append(out);
}
async function show(key) {
    current = key;
    document.documentElement.lang = lang;
    document.documentElement.dir = lang === "ar" ? "rtl" : "ltr";
    document.querySelector("[data-label]").textContent = t("library");
    document.title = t("library");
    document.querySelector("#language").textContent =
        lang === "ar" ? "English" : "العربية";
    nav.replaceChildren();
    const links = [
        "catalog",
        ...(user
            ? user.role === "owner"
                ? ["inventory", "orders", "reports", "notifications", "profile"]
                : [
                      "cart",
                      "orders",
                      "favorites",
                      "archive",
                      "notifications",
                      "profile",
                  ]
            : ["account"]),
    ];
    for (const k of links) button(nav, k, () => show(k));
    if (user)
        button(nav, "logout", async () => {
            await api("auth/logout", "POST");
            sessionStorage.removeItem("libraryToken");
            user = token = null;
            cart = [];
            await show("account");
        });
    const box = el("section");
    root.replaceChildren(box);
    el("h1", t(key), box);
    switch (key) {
        case "catalog":
            await catalog(box);
            break;
        case "account":
            account(box);
            break;
        case "inventory":
            await inventory(box);
            break;
        case "cart":
            checkout(box);
            break;
        case "orders":
            await pages(el("div", null, box), "orders", orderRow);
            break;
        case "favorites":
            await pages(el("div", null, box), "favorites", bookRow);
            break;
        case "notifications":
            await pages(el("div", null, box), key, (n, p) =>
                card(
                    p,
                    t(n.data.type) +
                        " · #" +
                        n.data.order_id +
                        (n.data.title
                            ? " · " +
                              n.data.title +
                              " · " +
                              n.data.days_remaining
                            : ""),
                ),
            );
            break;
        case "archive":
            await pages(el("div", null, box), "me/archive", (i, p) =>
                card(
                    p,
                    i.book.title +
                        " × " +
                        i.quantity +
                        " · " +
                        i.due_date +
                        (i.returned_at ? " · " + t("returned") : ""),
                ),
            );
            break;
        case "profile":
            form(
                box,
                "save",
                [
                    ["name", "text", user.name],
                    ["phone", "tel", user.phone],
                ],
                async (d) => {
                    user = await api("me", "PATCH", d);
                    feedback.textContent = t("ok");
                },
            );
            break;
        case "reports":
            report(box);
            break;
    }
}
document.querySelector("#language").onclick = handle(() => {
    lang = lang === "ar" ? "en" : "ar";
    localStorage.setItem("libraryLang", lang);
    return show(current);
});
handle(async () => {
    if (token) {
        try {
            user = await api("me");
        } catch {
            sessionStorage.removeItem("libraryToken");
            token = null;
        }
    }
    await show("catalog");
})();
