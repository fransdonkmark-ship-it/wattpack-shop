import struct,sys
def build(fn, nbytes, shift, out):
    rows=[]; prev_end=None
    for line in open(fn):
        a,b,c=line.strip().split(',')
        a=int(a)>>shift; b=int(b)>>shift
        if prev_end is not None and a>prev_end+1: rows.append((prev_end+1,'--'))
        if rows and rows[-1][1]==c and a<=prev_end+1: pass
        elif rows and rows[-1][0]==a: rows[-1]=(a,c)
        else: rows.append((a,c))
        prev_end=max(b, prev_end or 0)
    rows.append((prev_end+1,'--'))
    with open(out,'wb') as f:
        for s,c in rows:
            f.write(s.to_bytes(nbytes,'big')+c.encode()[:2])
    print(out,len(rows))
build('x/package/geo-whois-asn-country-ipv4-num.csv',4,0,'ip4.bin')
build('x/package/geo-whois-asn-country-ipv6-num.csv',8,64,'ip6.bin')
