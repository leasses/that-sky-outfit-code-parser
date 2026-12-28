"""111 未知 ID 的 FNV 变换穷举：精确 / //10 / hash//10==id / 字符串去首末位"""
import json

def fnv1a32(s):
    h = 0x811C9DC5
    for b in s.encode("utf-8"):
        h ^= b
        h = (h * 0x01000193) & 0xFFFFFFFF
    return h

intl = json.load(open(r"D:\sky\apk\Sky_0.35.6 (433304).apk\assets\Data\Resources\OutfitDefs.json", encoding="utf-8"))
fnv_of = {}
for it in intl:
    fnv_of.setdefault(fnv1a32(it["name"]), []).append((it["name"], it["type"]))

unknown = [("mask", 105594441), ("neck", 1442902), ("feet", 532093990),
           ("horn", 368049922), ("face", 599986885), ("hat", 744347437)]

for label, tid in unknown:
    exact = fnv_of.get(tid)
    # //10: FNV in [tid*10, tid*10+9]
    h10 = [x for h, xs in fnv_of.items() if tid * 10 <= h <= tid * 10 + 9 for x in xs]
    # 完整 hash 去掉末位数字：hash//10 == tid（hash >= 10^9）
    last_drop = [x for h, xs in fnv_of.items() if h >= 10**9 and h // 10 == tid for x in xs]
    # 字符串去首位：hash 首位去掉 == tid，即 hash in [tid*10, tid*10+9] 同 //10
    print(f"{label:6s} {tid:11d}:")
    print(f"   exact FNV : {exact}")
    print(f"   FNV//10 命中: {h10 if h10 else '无'}")
    print(f"   FNV去末位命中: {last_drop if last_drop else '无'}")

# 顺带验证已知槽
print()
print("已知槽验证（应 exact 命中）:")
known = [("body", 4283498658), ("wing", 1676224199), ("hair", 2494409544)]
for label, tid in known:
    print(f"   {label:6s} {tid} -> {fnv_of.get(tid)}")