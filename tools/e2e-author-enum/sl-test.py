import sys,urllib.request,urllib.error,subprocess,json
B="http://127.0.0.1:8899"; W=sys.argv[1]; PHP=sys.argv[2]; MODE=sys.argv[3]  # MODE: on | off
class NoRedir(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k): return None
op=urllib.request.build_opener(NoRedir)
def get(path):
    try: r=op.open(B+path,timeout=60); return r.status,r.headers.get("Location") or "",r.read().decode("utf-8","replace")
    except urllib.error.HTTPError as e: return e.code,e.headers.get("Location") or "",e.read().decode("utf-8","replace")
fail=0
def check(label,ok,info=""):
    global fail; fail+= not ok; print(f"{'PASS' if ok else 'FAIL'}  {label}  {info}")
answers={}
for p in ["/?author=3","/?author=999","/author/janedoe/","/author/nosuchuser/","/?author_name=janedoe","/?author_name=nosuchuser","/author/janedoe/feed/","/author/janedoe/page/2/"]:
    s,loc,body=get(p); answers[p]=(s,loc); leak="janedoe" in loc or "janedoe" in body
    print(f"   {p:<28} {s} {loc}  slug-leak={leak}")
post=get("/jane-post/"); oe=get("/wp-json/oembed/1.0/embed?url="+urllib.request.quote(B+"/jane-post/")); sm=get("/wp-sitemap-users-1.xml"); idx=get("/wp-sitemap.xml"); rest=get("/wp-json/wp/v2/users")
if MODE=="on":
    vals=set(answers.values())
    check("every author request gets the same answer (real or fake)", len(vals)==1, str(vals))
    check("that answer is a 301 to the home page", vals=={(301,B+"/")})
    check("no Location header reveals the slug", not any("janedoe" in l for _,l in answers.values()))
    check("post page: no /author/janedoe link", "author/janedoe" not in post[2])
    check("post page: no comment-author-janedoe class", "comment-author-janedoe" not in post[2])
    check("post page: still renders (200) with comment", post[0]==200 and "Jane comments" in post[2])
    check("oEmbed: no slug", "janedoe" not in oe[2], oe[2][oe[2].find('"author_'):oe[2].find('"author_')+120] if '"author_' in oe[2] else "")
    check("users sitemap gone", sm[0]==404 and "janedoe" not in sm[2], str(sm[0]))
    check("sitemap index lists no users sitemap", "wp-sitemap-users" not in idx[2])
    check("REST users endpoint not public", rest[0] in (401,404) and "janedoe" not in rest[2], str(rest[0]))
else:
    print("   baseline leaks:", {"?author=3 Location":answers["/?author=3"][1], "post byline":"author/janedoe" in post[2], "comment class":"comment-author-janedoe" in post[2], "oembed":"janedoe" in oe[2], "users sitemap":sm[0]})
print("FAILED:",fail)
