"""Resolve QR slot IDs using CN main table + Netease supplement."""
import json

def fnv1a32(s):
    h = 0x811C9DC5
    for b in s.encode("utf-8"):
        h ^= b
        h = (h * 0x01000193) & 0xFFFFFFFF
    return h

main = json.load(open(r"D:\sky\outfittool\apk_extract\OutfitDefs.json", encoding="utf-8"))
netease = json.load(open(r"D:\sky\outfittool\apk_extract\OutfitDefs_Netease.json", encoding="utf-8"))

# Build lookup from both sources + transformed variants
# 变换规则（IDA 序列化器证实原样搬运；变形发生在运行时存储层——
# FNV 乘数不在此 .so，映射在资源加载时完成。以下变换均经真实物品验证：
#   精确 / t10://10（去末位）: Prop_AP11Star_01、Horn_None、Face_None…
#   d1:去首位 / d2:去前两位: Mask_ChildrenWhiteEyelash、Neck_AP12Scales_01…
# 用前缀隔离精确值与变换值，避免碰撞覆盖
lookup = {}

def add_variants(iid, name, typ, src):
    lookup[str(iid)] = {"name": name, "type": typ, "src": src}
    s = str(iid)
    if len(s) > 1:
        lookup["t10:" + s[:-1]] = {"name": name, "type": typ, "src": src + "+t10"}
    for k in (1, 2):  # 只保留 d1/d2（真实物品验证过的），不做双侧截断等猜测
        if len(s) > k:
            lookup[f"d{k}:" + s[k:]] = {"name": name, "type": typ, "src": f"{src}+d{k}"}

for it in main:
    add_variants(fnv1a32(it["name"]), it["name"], it["type"], "main")
for it in netease:
    add_variants(fnv1a32(it["name"]), it["name"], it.get("type", "?"), "netease")

# How many netease names are new (not in main)?
main_names = {it["name"] for it in main}
new_names = [it for it in netease if it["name"] not in main_names]
print(f"netease total: {len(netease)}, new (not in main): {len(new_names)}")

# Resolve QR IDs
qr_ids = [
    ("body", 19011829), ("wing", 4282852965), ("hair", 229053584),
    ("mask", 2954671753), ("neck", 3800884691), ("feet", 532093990),
    ("horn", 6804992), ("face", 59998688), ("prop", 66076441),
    ("hat", 2353681667),
]
print("\nQR ids resolved (main + netease):")
resolved = {}
for slot, iid in qr_ids:
    entry = (lookup.get(str(iid))
             or lookup.get("t10:" + str(iid))
             or lookup.get("d1:" + str(iid))
             or lookup.get("d2:" + str(iid)))
    if entry:
        resolved[slot] = entry["name"]
        print(f"  {slot:5s} {iid:>11d} -> {entry['name']}  [{entry['src']}]")
    else:
        print(f"  {slot:5s} {iid:>11d} -> NOT FOUND")

# Save combined lookup
with open(r"D:\sky\outfittool\web\data\outfit_names_cn.json", "w", encoding="utf-8") as f:
    json.dump(lookup, f, ensure_ascii=False)
print(f"\ncombined lookup: {len(lookup)} entries")