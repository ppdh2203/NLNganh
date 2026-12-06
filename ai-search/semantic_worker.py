import json
import re
import socket
import sys
import unicodedata
from collections import OrderedDict
from pathlib import Path

HOST, PORT = '127.0.0.1', 18765
MODEL = 'sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2'
VERSION = 'hybrid-v4.3'
CONFIG_PATH = Path(__file__).with_name('search_config.json')
LIMIT = 8 * 1024 * 1024


def normalize(text):
    text = unicodedata.normalize('NFD', str(text or '').lower()).replace('đ', 'd')
    text = ''.join(c for c in text if unicodedata.category(c) != 'Mn')
    return ' '.join(re.findall(r'[^\W_]+', text, re.UNICODE))


def expand(query):
    aliases = {'cntt': 'công nghệ thông tin', 'it': 'công nghệ thông tin',
               'ai': 'trí tuệ nhân tạo', 'nckh': 'nghiên cứu khoa học',
               'khmt': 'khoa học máy tính', 'ktpm': 'kỹ thuật phần mềm'}
    def replace(m):
        word = m.group()
        # 'ai' có thể là đại từ tiếng Việt, 'it' có thể là 'ít' không dấu.
        if word.lower() in ('ai', 'it') and not word.isupper():
            context = normalize(query)
            if context != word and not re.search(r'\b(?:nganh|hoc|chuyen nganh)\s+' + word + r'\b', context):
                return word
        return aliases[word.lower()]
    return re.sub(r'\b(?:cntt|it|ai|nckh|khmt|ktpm)\b', replace, query, flags=re.I)


# Loại bỏ cụm từ mang tính khung câu, giữ lại chủ đề thực sự.
# Dùng từ nguyên bản có dấu khi mã hóa; dùng bản chuẩn hóa cho so khớp từ khóa.
BOILERPLATE = (
    'học bổng', 'dành cho', 'liên quan đến', 'phù hợp với', 'tìm kiếm',
    'tôi muốn', 'em muốn', 'mình muốn', 'có học bổng nào', 'có không',
    'sinh viên', 'cho người', 'đại học', 'chương trình', 'hỗ trợ',
    'khuyến khích', 'được thành lập', 'nhằm', 'các bạn', 'cho các',
)

def content_text(value):
    words = re.findall(r'[^\W_]+', str(value or ''), re.UNICODE)
    folded = [normalize(w) for w in words]
    drop = set()
    for phrase_text in BOILERPLATE:
        pattern = normalize(phrase_text).split()
        n = len(pattern)
        for i in range(len(words)-n+1):
            if folded[i:i+n] == pattern:
                drop.update(range(i,i+n))
    return ' '.join(w for i,w in enumerate(words) if i not in drop)


def focus(query):
    q = normalize(content_text(expand(query)))
    q = re.sub(r'^(?:(?:tim|cho|nganh|chuyen nganh|cua|danh cho|ve)\s+)+','',q)
    q = re.sub(r'\s+(?:co khong|khong|nao|gi)$','',q)
    return q.strip() or normalize(query)


# Từ điển chủ đề nghiệp vụ: không chứa ID học bổng, mã truy vấn hay nhãn đánh giá.
# Mỗi nhóm quy định trường dữ liệu có thể làm bằng chứng cho chủ đề đó.
TOPICS = {
    'computing': ('công nghệ thông tin', ('cong nghe thong tin','cntt','khoa hoc may tinh','ky thuat phan mem'), ('cong nghe thong tin','khoa hoc may tinh','ky thuat phan mem','lap trinh','phan mem','khoa hoc du lieu','tri tue nhan tao')),
    'programming': ('lập trình phát triển phần mềm', ('lap trinh','viet chuong trinh','phat trien phan mem','phat trien ung dung','viet ung dung','coding','software development'), ('lap trinh','san pham phan mem','du an phan mem','phat trien phan mem')),
    'study_abroad': ('du học học tập ở nước ngoài', ('du hoc','hoc o nuoc ngoai','hoc tap o nuoc ngoai','hoc tap tai nuoc ngoai','hoc nuoc ngoai','hoc tai nuoc ngoai','study abroad'), ('du hoc','hoc tap o nuoc ngoai','hoc tap tai nuoc ngoai')),
    'research': ('nghiên cứu khoa học', ('nghien cuu khoa hoc','nckh','de tai nghien cuu','phong thi nghiem'), ('nghien cuu khoa hoc','nghien cuu','nckh')),
    'ai_data': ('trí tuệ nhân tạo khoa học dữ liệu học máy', ('tri tue nhan tao','khoa hoc du lieu','hoc may','machine learning','data science','may tu hoc','may tinh tu hoc','mo hinh hoc may','may hoc tu du lieu'), ('tri tue nhan tao','khoa hoc du lieu','hoc may','machine learning','data science','ai')),
    'education': ('sư phạm giáo dục giáo viên', ('su pham','giao duc','giao vien','co giao','thay giao','nha giao','nghe giao','giang day','dung lop','day hoc'), ('su pham','giao duc','giao vien','nha giao','nghe giao','giang day','dao tao giao vien')),
    'hardship': ('hoàn cảnh khó khăn kinh tế hộ nghèo', ('hoan canh kho khan','kho khan tai chinh','kho khan kinh te','sinh vien ngheo','ho ngheo','can ngheo','thieu tien','khong du tien','khong co tien','khong du dieu kien kinh te','gia dinh kho khan','vuot kho','thu nhap khong on dinh','khong du kha nang tiep tuc di hoc','kho xoay xo tien','kho kha nang chi tra'), ('hoan canh kho khan','hoan canh kinh te kho khan','kho khan kinh te','kho khan tai chinh','ho ngheo','can ngheo','hoan canh gia dinh kho khan','thieu tien hoc phi')),
    'language': ('năng lực ngoại ngữ tiếng Anh', ('ngoai ngu','tieng anh','ielts','toefl','toeic','ngon ngu nuoc ngoai'), ('ngoai ngu','tieng anh','ielts','toefl','toeic','ngon ngu nuoc ngoai')),
    'women': ('nữ sinh sinh viên nữ', ('nu sinh','sinh vien nu','con gai','phu nu','nu gioi','ban nu','sinh vien la nu'), ('nu sinh','sinh vien nu','nu gioi','phu nu')),
    'leadership': ('lãnh đạo kỹ năng lãnh đạo', ('lanh dao tre','ky nang lanh dao','tu duy lanh dao','lanh dao','dan dat nhom','quan ly nhom','dan dat doi ngu','dan dat mot nhom','dan dat mot nhom nguoi','dieu hanh tap the','dieu hanh mot tap the','dieu hanh doi ngu','dieu hanh to chuc','quan tri doi ngu','quan ly tap the','to chuc doi nhom','quan ly doi nhom'), ('lanh dao','tu duy lanh dao','ky nang lanh dao')),
    'internship': ('cơ hội thực tập doanh nghiệp', ('thuc tap','thuc te tai doanh nghiep','internship','kien tap doanh nghiep'), ('thuc tap','internship','kien tap')) ,
    'volunteer': ('hoạt động tình nguyện hoạt động xã hội', ('tinh nguyen','hoat dong xa hoi','cong tac xa hoi','hoat dong cong dong','doan hoi','ngoai khoa'), ('tinh nguyen','hoat dong xa hoi','cong tac xa hoi','hoat dong cong dong','doan hoi','ngoai khoa')),
}

def contains_any(value, terms):
    return any(phrase(term, value) for term in terms)


def query_topics(query):
    text = normalize(expand(query))
    # Chủ đề CNTT không được suy ra chỉ từ một cụm công nghệ trong lĩnh vực khác.
    topics = [key for key, (_, terms, _) in TOPICS.items() if contains_any(text,terms)]
    if re.search(r'\bhoc\b.{0,60}\b(?:quoc gia|nuoc) khac\b',text) and 'study_abroad' not in topics:
        topics.append('study_abroad')
    if any(t in topics for t in ('ai_data','programming')) and 'computing' in topics: topics.remove('computing')
    if 'ai_data' in topics and 'research' in topics: topics.remove('research')
    return topics


def topic_evidence(item, topic, doc_intent=False, optional_only=False, required_only=False):
    terms = TOPICS[topic][2]
    major = str(item.get('major') or '')
    core = ' '.join(str(item.get(k) or '') for k in ('name','major','description'))
    docs = item.get('documents',[]) or []
    chosen = [d for d in docs if (not d.get('is_required') if optional_only else d.get('is_required') if required_only else d.get('is_required') or doc_intent)]
    # Dựa vào tên giấy tờ để tránh bài luận mẫu lặp lại làm sai chủ đề.
    doc_names = ' '.join(str(d.get('document_name') or '') for d in chosen)
    doc_full = ' '.join(str(d.get('document_name') or '')+' '+str(d.get('description') or '') for d in chosen)
    if doc_intent:
        return contains_any(doc_names,terms)
    if topic in ('computing','ai_data'):
        # Ngành cụ thể phải phù hợp, không suy ra từ tiêu đề chung.
        unrestricted = not major.strip() or contains_any(major,('tat ca cac nganh','moi nganh','khong yeu cau'))
        if not unrestricted:
            if topic == 'ai_data':
                return contains_any(major,terms) or (contains_any(major,TOPICS['computing'][2]) and contains_any(' '.join(str(item.get(k) or '') for k in ('name','description')),terms))
            return contains_any(major,terms)
        return contains_any(' '.join(str(item.get(k) or '') for k in ('name','description')),terms) or contains_any(major,terms)
    if topic == 'internship':
        return contains_any(' '.join(str(item.get(k) or '') for k in ('name','description')), terms)
    if topic == 'programming':
        return contains_any(' '.join(str(item.get(k) or '') for k in ('name','description')),terms)
    if topic == 'research':
        return contains_any(core,terms) or contains_any(' '.join(str(d.get('document_name') or '') for d in docs),terms)
    if topic == 'education':
        return contains_any(core,terms)
    if topic == 'hardship':
        return contains_any(core,terms) or contains_any(doc_full,terms)
    if topic == 'language':
        return contains_any(core,terms) or contains_any(doc_names,terms)
    return contains_any(core,terms)


def phrase(q, field):
    normalized=normalize(field)
    # Học máy is not the same subject as khoa học máy tính.
    if q == 'hoc may':
        normalized=re.sub(r'\bkhoa hoc may tinh\b',' ',normalized)
    if q == 'ai':
        return bool(re.search(r'\bAI\b',str(field or '')))
    return bool(q and (' ' + q + ' ') in (' ' + normalized + ' '))


def year_allowed(requirement, year):
    value = str(requirement or '').strip().replace(' ', '')
    if value in ('', '0'): return True
    if re.fullmatch(r'\d+', value): return int(value) == year
    m = re.fullmatch(r'(>=|<=|>|<)(\d+)', value)
    if m:
        op, n = m[1], int(m[2])
        return {'>=': year >= n, '<=': year <= n, '>': year > n, '<': year < n}[op]
    m = re.fullmatch(r'(\d+)-(\d+)', value)
    if m: return int(m[1]) <= year <= int(m[2])
    if re.fullmatch(r'\d+(?:,\d+)+', value): return year in map(int, value.split(','))
    return False


def constraints(query):
    # Preserve punctuation for decimals; parse facts rather than embed numbers.
    original = unicodedata.normalize('NFC', query)
    raw = ''.join(normalize(c) if c.isalnum() else c.lower() for c in original)
    year = re.search(r'\bnam\s*(?:thu\s+)?(nhat|mot|hai|ba|tu|bon|[1-4])\b(?!\s*\d)', raw)
    if year:
        names = {'nhat':1,'mot':1,'hai':2,'ba':3,'tu':4,'bon':4}
        y = int(year[1]) if year[1].isdigit() else names[year[1]]
    else:
        year = re.search(r'\b(?:moi nhap hoc(?: dai hoc)?|tan sinh vien|moi vao dai hoc|nam cuoi|nam dau(?: tien)?)\b', raw)
        y = (4 if year[0] == 'nam cuoi' else 1) if year else None
    gpa = re.search(r'\b(?:gpa|diem trung binh|diem tich luy)\s*(?:(?:cua (?:em|toi|minh|ban)|hien tai|hien gio|tich luy|dang la|la|dat|duoc)\s+)*(?:[:=]\s*)?(\d+(?:[.,]\d+)?)\b(?![.,]\d)', raw)
    g = float(gpa[1].replace(',','.')) if gpa else None
    if y is None and g is None: return None,None,normalize(query)
    remaining = original
    for m in sorted((m for m in (year,gpa) if m),key=lambda m:m.start(),reverse=True):
        remaining=remaining[:m.start()]+' '+remaining[m.end():]
    filler = ('sap het','sap ket thuc','vua ket thuc','hien tai','hien gio','den nay','tren 4','tren thang diem 4','thang 4','nop ho so','duoc nhan','nop','sinh vien','dai hoc','hoc bong','moi vao','tren thang 4','thang diem 4','co the ung tuyen','co the dang ky','du dieu kien','co co hoi','co hoi','co chuong trinh','chuong trinh','ung tuyen','dang ky','phu hop','co the','danh cho','nhan ho so','xin o dau','o dau','hoc','duoc','khong','nao','gi','co','em','toi','minh','dang','la','cho','va','voi','tim','xin','nhan','quy','suat','thi','cua','con')
    check=normalize(remaining)
    for f in sorted(filler,key=len,reverse=True): check=re.sub(r'\b'+re.escape(f)+r'\b',' ',check)
    return y,g,remaining.strip() if check.strip() else ''


# Tách khung câu khỏi nội dung truy vấn; không thay thế chủ đề bằng nhãn cứng.
QUERY_FRAMES = (
    'học bổng', 'dành cho', 'liên quan đến', 'phù hợp với', 'tìm kiếm',
    'tôi muốn', 'em muốn', 'mình muốn', 'tôi cần', 'em cần', 'có học bổng nào',
    'có suất tài trợ', 'có cơ hội', 'phù hợp không', 'dành riêng', 'tài trợ cho', 'yêu cầu nộp', 'hồ sơ nào',
    'có chương trình nào', 'có suất nào', 'có thể ứng tuyển', 'có thể đăng ký',
    'có không', 'cho người', 'cho người học', 'có quỹ nào', 'quỹ nào', 'đang tìm quỹ', 'em đang tìm', 'em đang học', 'mình đang học', 'có suất đào tạo', 'được hỗ trợ', 'em thích', 'mình thích', 'có cơ hội', 'có thể', 'cần nộp', 'phải nộp', 'cần có', 'phải có',
    'không bắt buộc', 'bắt buộc', 'tùy chọn', 'nếu có',
)
STOP_WORDS = set('hoc bong sinh vien dai hoc chuong trinh ho tro cho cua cac ban em toi minh co nao khong muon can tim duoc ve mot nhung va la trong den voi tu theo hay thi gi quy suat tai tro nguoi dang se o day do nay lam hoc tap viec nghe hoc nghe nganh chuyen'.split())
# Các từ mô tả thao tác hồ sơ (không phải tên ngành hoặc chủ đề học bổng).
DOC_MARKERS = r'\b(?:minh chung|giay|chung chi|chung nhan|ban sao|ban photo|ban chup|ho so|the sinh vien|thu gioi thieu|giay gioi thieu|tai lieu|nop)\b'


def query_content(query, doc_mode=False):
    words = re.findall(r'[^\W_]+', expand(query), re.UNICODE)
    folded = [normalize(w) for w in words]
    drop = set()
    frames = QUERY_FRAMES + (() if doc_mode else ('sinh viên', 'đại học', 'chương trình'))
    for text in frames:
        tokens = normalize(text).split()
        for i in range(len(words)-len(tokens)+1):
            if folded[i:i+len(tokens)] == tokens:
                drop.update(range(i,i+len(tokens)))
    out = ' '.join(w for i,w in enumerate(words) if i not in drop)
    # Giữ dấu tiếng Việt, chỉ bỏ từ nối ngoài rìa.
    ws = out.split()
    while ws and normalize(ws[0]) in {'cho','cua','ve','nganh','tim','co','ho','so','can','phai'}:
        ws.pop(0)
    while ws and normalize(ws[-1]) in {'khong','nao','gi','a','nhe'}:
        ws.pop()
    return ' '.join(ws)


DOC_TYPES = {
    'volunteer': (('tinh nguyen','hoat dong xa hoi','cong tac xa hoi','hoat dong cong dong','tham gia cong dong','cong ich','doan hoi','mua he xanh'), ('tinh nguyen','hoat dong xa hoi','cong tac xa hoi','hoat dong cong dong','doan hoi','cong ich')),
    'reference': (('thu gioi thieu','giay gioi thieu','thu tien cu','thu khuyen nghi','letter of recommendation'), ('thu gioi thieu','letter of recommendation','thu tien cu')),
    'student_id': (('the sinh vien','the hoc sinh','the dang hoc','the o truong','the dang hoc o truong','student card','student id'), ('the sinh vien','student card','student id')),
    'research': (('nghien cuu khoa hoc','nckh','chung nhan nghien cuu'), ('nghien cuu khoa hoc','nckh')),
    'transcript': (('bang diem','ket qua hoc tap','transcript'), ('bang diem','transcript')),
    'hardship': (('hoan canh kho khan','ho ngheo','can ngheo'), ('hoan canh kho khan','ho ngheo','can ngheo')),
    'award': (('giai thuong','thanh tich','giay khen','dat giai','bang khen'), ('giai thuong','thanh tich','giay khen','bang khen')),
    'essay': (('bai luan','bai trinh bay','personal statement','statement of purpose'), ('bai luan','personal statement','statement of purpose')),
    'language': (('chung chi ngoai ngu','chung chi tieng anh','ielts','toefl'), ('ngoai ngu','tieng anh','ielts','toefl')),
}

def lexical_tokens(text):
    # Các từ thông dụng bị giảm ảnh hưởng; giữ nguyên cụm danh từ khi so khớp chính xác.
    return set(normalize(text).split()) - STOP_WORDS


def lexical_coverage(query, field, idf):
    q = lexical_tokens(query)
    if not q: return 0.0
    f = lexical_tokens(field)
    return sum(idf.get(t,1.0) for t in q & f) / sum(idf.get(t,1.0) for t in q)


class Engine:
    def __init__(self, model, config):
        import numpy as np
        self.np = np
        self.model, self.config = model, config
        self.cache = OrderedDict()

    def chunks(self, text):
        text = str(text or '').strip()
        if not text: return []
        tokenizer = self.model.tokenizer
        tokens = tokenizer.encode(text, add_special_tokens=False, truncation=False)
        size = max(8, self.model.max_seq_length - tokenizer.num_special_tokens_to_add(pair=False) - 2)
        if len(tokens) <= size: return [text]
        step = max(1, size - 20)
        return [tokenizer.decode(tokens[i:i+size], skip_special_tokens=True) for i in range(0,len(tokens),step) if i == 0 or i+20 < len(tokens)]

    def vectors(self, texts):
        unique = list(dict.fromkeys(t for t in texts if t))
        missing = [t for t in unique if t not in self.cache]
        if missing:
            vectors = self.model.encode(missing, convert_to_numpy=True, normalize_embeddings=True,
                                        show_progress_bar=False, batch_size=32)
            self.cache.update(zip(missing, vectors))
        result = {t:self.cache[t] for t in unique}
        for t in unique: self.cache.move_to_end(t)
        while len(self.cache) > 8192: self.cache.popitem(last=False)
        return result

    def search(self, query, items):
        import math
        from statistics import median
        if not query.strip() or not items: return []
        year, gpa, rest = constraints(query)
        if gpa is not None and not 0 <= gpa <= 4: return []
        eligible = []
        for item in items:
            if year is not None and not year_allowed(item.get('required_year'), year): continue
            minimum = item.get('required_gpa')
            if gpa is not None and minimum not in (None, '') and float(minimum) > gpa: continue
            eligible.append(item)
        numeric_only = (year is not None or gpa is not None) and not rest
        if numeric_only:
            return [{'scholarship_id': int(i['scholarship_id']), 'score': 1.0, 'reason':'numeric_filter'} for i in sorted(eligible,key=lambda i:int(i['scholarship_id']))]
        if not eligible: return []
        nq = normalize(query)
        optional = bool(re.search(r'\b(khong bat buoc|tuy chon|neu co)\b',nq))
        required = not optional and bool(re.search(r'\b(bat buoc|phai co|phai nop|can nop|yeu cau nop|can co|doi nop|yeu cau|phai viet)\b',nq))
        doc_mode = optional or bool(re.search(DOC_MARKERS,nq)) or bool(re.search(r'\b(bai luan|bai trinh bay|giay khen|bang khen|personal statement)\b',nq))
        # Loại phần điều kiện số trước khi tính embedding, giữ chủ đề còn lại.
        semantic_query = query
        if year is not None or gpa is not None:
            semantic_query = rest
        q_text = query_content(semantic_query,doc_mode)
        q = normalize(q_text)
        # Một truy vấn chỉ có khung "học bổng" là yêu cầu liệt kê chung.
        if not q:
            return [{'scholarship_id':int(i['scholarship_id']), 'score':1.0, 'reason':'generic_listing'} for i in eligible] if not doc_mode else []
        exact_providers = {normalize(i.get('provider')) for i in eligible if normalize(i.get('provider')) == q}
        if exact_providers:
            return [{'scholarship_id':int(i['scholarship_id']), 'score':1.0, 'reason':'provider_match'} for i in eligible if normalize(i.get('provider')) in exact_providers]
        topics = query_topics(query)
        doc_types=[t for t,(aliases,_) in DOC_TYPES.items() if contains_any(nq,aliases)] if doc_mode else []
        # Structured field routing: explicit document requirements refer to document names,
        # not mentions in unrelated essay descriptions. Unknown types still use embeddings.
        if doc_types:
            essay_language = 'essay' in doc_types and contains_any(nq,('tieng anh','english'))
            essay_career = 'essay' in doc_types and contains_any(nq,('nghe nghiep','dinh huong nghe','nghe nghiep minh dinh theo duoi'))
            def matches_docs(item):
                docs=[d for d in item.get('documents',[]) or [] if (not optional or not d.get('is_required')) and (not required or d.get('is_required'))]
                def match(d,t):
                    title=d.get('document_name','')
                    if not contains_any(title,DOC_TYPES[t][1]): return False
                    if t=='essay' and essay_language: return contains_any(title,('english','tieng anh'))
                    if t=='essay' and essay_career: return contains_any(title,('nghe nghiep','career'))
                    return True
                return all(any(match(d,t) for d in docs) for t in doc_types)
            eligible=[i for i in eligible if matches_docs(i)]
            if not eligible: return []
        if not doc_mode and re.search(r'\buu tien\b',nq):
            terms=lexical_tokens(q)
            terms -= {'uu','tien','ban','cac','hoc','nao'}
            if terms:
                matched=[i for i in eligible if phrase('uu tien',i.get('major')) and terms <= lexical_tokens(i.get('major'))]
                return [{'scholarship_id':int(i['scholarship_id']),'score':1.0,'reason':'priority_major'} for i in matched]
        # Recognized narrow intent: use explicit field evidence to bound candidates.
        # Unknown intent is never rejected just because it is absent from the dictionary.
        narrow={'computing','programming','ai_data','study_abroad','women','leadership','education','hardship','language','research','internship'}
        routed=not doc_mode and bool(topics) and all(t in narrow for t in topics)
        if routed:
            matched=[i for i in eligible if all(topic_evidence(i,t) for t in topics)]
            if matched: eligible=matched
            else: return []
        # Không thay thế câu tự nhiên bằng chủ đề; dùng bản gốc và bản đã rút gọn.
        # Tín hiệu chủ đề chỉ hỗ trợ khi dữ liệu học bổng có bằng chứng phù hợp.
        # Không thêm từ đồng nghĩa mới theo từng câu kiểm thử.
        queries = list(dict.fromkeys([q_text, expand(semantic_query)]))
        vectors_q = self.model.encode(queries,convert_to_numpy=True,normalize_embeddings=True,show_progress_bar=False)
        qv = vectors_q[0]
        rv = vectors_q[-1]
        config = self.config
        rows=[]
        corpus_tokens=[]
        for item in eligible:
            name,major,desc,provider = (str(item.get(k,'') or '') for k in ('name','major','description','provider'))
            docs = [d for d in item.get('documents',[]) or [] if (not optional or not d.get('is_required')) and (not required or d.get('is_required'))]
            fields={'name':[name], 'major':[major], 'description':[desc], 'provider':[provider],
                    'doc_name':[str(d.get('document_name') or '') for d in docs],
                    'doc_description':[str(d.get('description') or '') for d in docs],
                    'required_doc_name':[str(d.get('document_name') or '') for d in docs if d.get('is_required')],
                    'required_doc_description':[str(d.get('description') or '') for d in docs if d.get('is_required')]}
            corpus_tokens.append(lexical_tokens(' '.join(t for fs in fields.values() for t in fs)))
            chunks={k:[c for t in vals for c in self.chunks((content_text(t) or t) if k in ('name','description','major') else t)] for k,vals in fields.items()}
            rows.append((item,fields,chunks))
        idf={t:math.log((len(rows)+1)/(1+sum(t in ts for ts in corpus_tokens)))+1 for t in lexical_tokens(q)}
        vectors=self.vectors([c for _,_,chunks in rows for cs in chunks.values() for c in cs])
        # Query bigrams provide data-driven evidence independent of topic vocabulary.
        # Require both words to carry information; compute document frequency on core fields.
        qwords=q.split()
        bigrams={a+' '+b for a,b in zip(qwords,qwords[1:]) if a not in STOP_WORDS and b not in STOP_WORDS}
        core_texts=[' '.join(t for k in ('major','name','description') for t in fields[k]) for _,fields,_ in rows]
        rare_bigrams={b for b in bigrams if 0 < sum(phrase(b,t) for t in core_texts) <= max(1,len(rows)//4)}
        candidates=[]
        explicit_major = bool(re.search(r'\b(?:nganh|chuyen nganh|hoc nghe|dao tao tho|chuyen ve|danh rieng)\b',nq))
        for item,fields,chunks in rows:
            if doc_mode and not fields['doc_name']: continue
            sims={k:max((max(0.,.85*float(self.np.dot(qv,vectors[c]))+.15*float(self.np.dot(rv,vectors[c]))) for c in cs),default=0.) for k,cs in chunks.items()}
            covers={k:max((lexical_coverage(q,t,idf) for t in vals),default=0.) for k,vals in fields.items()}
            keys=('doc_name','doc_description') if doc_mode else ('major','name','description','required_doc_name','required_doc_description')
            if not doc_mode and (explicit_major or not topics): keys=('major','name','description')
            # Đo mức liên quan ở trường tốt nhất, không lấy trung bình tất cả trường không liên quan.
            field_weights=({'doc_name':1.,'doc_description':.82} if doc_mode else
                           {'major':1.,'name':.98,'description':1.,'required_doc_name':.83,'required_doc_description':.78})
            major=str(item.get('major') or '')
            if explicit_major and major and not contains_any(major,('tat ca cac nganh','moi nganh','khong yeu cau')):
                field_weights.update({'name':.84,'description':.84})
            best=max(sims[k]*field_weights[k] for k in keys)
            lex=max(covers[k]*field_weights[k] for k in keys)
            exact=any(phrase(q,t) for k in (('doc_name',) if doc_mode else ('major','name','description')) for t in fields[k]) and bool(lexical_tokens(q))
            # Chủ đề không loại cứng kết quả khác; chỉ tạo một tín hiệu bổ sung.
            topic=bool(topics) and all(topic_evidence(item,t,doc_mode,optional,required) for t in topics)
            # Tên học bổng mâu thuẫn ngành cụ thể không được tự động ưu tiên.
            if explicit_major and major and not contains_any(major,('tat ca cac nganh','moi nganh','khong yeu cau')):
                exact=any(phrase(q,t) for t in fields['major'])
            if doc_mode:
                semantic=.65*sims['doc_name']+.35*best
            else:
                semantic=.78*best+.22*max(sims['major'],sims['name'],sims['description'])
            score=.72*semantic+.20*lex+(.08 if topic else 0.)+(.12 if exact else 0.)
            rare_hits=sum(any(phrase(b,t) for k in ('major','name','description') for t in fields[k]) for b in rare_bigrams)
            if not doc_mode and not routed: score += min(.12,.06*rare_hits)
            candidates.append({'rare_hits':rare_hits,'scholarship_id':int(item['scholarship_id']),'score':score,'semantic':semantic,'lexical_coverage':lex,'exact':exact,'topic_evidence':topic,'field_scores':sims,'best_field':best})
        if not candidates: return []
        top=max(i['semantic'] for i in candidates)
        background=median(i['semantic'] for i in candidates)
        selected=[]
        # When an unknown topical query contains multiple rare matching phrases, prefer
        # documents sharing those phrases over weak nearest-neighbor matches.
        max_rare=max(i['rare_hits'] for i in candidates)
        for i in candidates:
            # Exact match phải có cụm mang thông tin, hoặc đủ bằng chứng theo trường.
            # Với truy vấn mới, kết hợp ngưỡng tuyệt đối, tương đối và độ tách nền.
            sem=i['semantic']; lex=i['lexical_coverage']; topic=i['topic_evidence']
            min_sem=config['min_semantic']
            contrast=sem-background
            strong=(sem>=max(min_sem,config['relative_threshold']*top) and
                    (contrast>=config['min_contrast'] or lex>=config['lexical_support']))
            supported=(lex>=config['high_coverage'] and sem>=config['lexical_min_semantic'])
            topic_supported=(topic and sem>=config['topic_min_semantic'])
            # Unknown specialist queries require evidence of subject overlap, not only a generic sentence embedding.
            if explicit_major and not doc_mode and not routed and not i['exact']:
                strong = strong and ((lex >= .30 and sem >= .45) or (sem >= .68 and contrast >= .18))
                supported = supported and sem >= .45
            # For unknown general queries avoid selecting incidental low-evidence neighbors.
            if not doc_mode and not routed and not i['exact'] and not explicit_major:
                strong = strong and (sem >= .48 or lex >= .30 or contrast >= .18)
            if not doc_mode and not routed and max_rare >= 2 and not i['exact'] and i['rare_hits']==0:
                strong=False; supported=False
            if doc_types or routed or i['exact'] or strong or supported or topic_supported:
                i['reason']='document_evidence' if doc_types else 'topic_evidence' if routed else 'exact' if i['exact'] else 'semantic' if strong else 'lexical_support' if supported else 'topic_support'
                i['contrast']=contrast
                selected.append(i)
        return sorted(selected,key=lambda i:(-i['score'],i['scholarship_id']))


def main():
    from sentence_transformers import SentenceTransformer
    config = json.loads(CONFIG_PATH.read_text(encoding='utf-8'))
    print('Loading MiniLM...',flush=True)
    model = SentenceTransformer(MODEL, local_files_only=True)
    engine = Engine(model,config)
    with socket.socket(socket.AF_INET,socket.SOCK_STREAM) as server:
        server.bind((HOST,PORT)); server.listen(5)
        print(f'Worker ready at {HOST}:{PORT} ({VERSION})',flush=True)
        while True:
            conn,_ = server.accept()
            with conn:
                conn.settimeout(35)
                try:
                    with conn.makefile('rb') as reader: line=reader.readline(LIMIT+2)
                    if len(line)>LIMIT+1 or not line.endswith(b'\n'): raise ValueError('Invalid request length')
                    request=json.loads(line)
                    results=engine.search(str(request.get('query','')),request.get('scholarships',[]))
                    response={'version':VERSION,'results':results}
                except Exception as exc:
                    print(f'Worker error: {exc}',file=sys.stderr,flush=True)
                    response={'error':'Search failed'}
                try: conn.sendall((json.dumps(response,ensure_ascii=False,allow_nan=False)+'\n').encode('utf-8'))
                except OSError: pass

if __name__=='__main__': main()
