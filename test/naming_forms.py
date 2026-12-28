"""测试：111 的 ID 是否匹配「无前缀名称」的 FNV（mesh 名而非资源全名）"""
import json

def fnv1a32(s):
    h = 0x811C9DC5
    for b in s.encode("utf-8"):
        h ^= b
        h = (h * 0x01000193) & 0xFFFFFFFF
    return h

intl = json.load(open(r"D:\sky\apk\Sky_0.35.6 (433304).apk\assets\Data\Resources\OutfitDefs.json", encoding="utf-8"))

# 111 各槽 ID
ids_111 = {
    "body": 4283498658, "wing": 1676224199, "hair": 2494409544,
    "mask": 105594441, "neck": 1442902, "feet": 532093990,
    "horn": 368049922, "face": 599986885, "prop": 63897662, "hat": 744347437,
}

# 建两种索引：全名 FNV 与 裸名 FNV
full_map, bare_map = {}, {}
for it in intl:
    full_map[fnv1a32(it["name"])] = (it["name"], it["type"])
    bare = it["name"][len("CharSkyKid_"):] if it["name"].startswith("CharSkyKid_") else it["name"]
    bare_map[fnv1a32(bare)] = (it["name"], it["type"])

print("111 ID × 名称形式对照：")
for slot, iid in ids_111.items():
    f = full_map.get(iid)
    b = bare_map.get(iid)
    # mesh 字段也试
    m = None
    if it_ok := True:
        pass
    print(f"  {slot:5s} {iid:11d}: 全名={f}  裸名={b}")

# mesh 名索引
mesh_map = {}
for it in intl:
    mesh_map[fnv1a32(it.get("mesh", ""))] = (it["name"], it["type"])
print()
print("mesh 名对照：")
for slot, iid in ids_111.items():
    m = mesh_map.get(iid)
    print(f"  {slot:5s} {iid:11d}: mesh={m}")