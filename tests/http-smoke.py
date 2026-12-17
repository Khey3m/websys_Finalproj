"""Real-HTTP checks against the isolated fictional portfolio demo only."""
import http.cookiejar
import html
import json
import re
import sys
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request

ORIGIN = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:4182'
if urllib.parse.urlsplit(ORIGIN).hostname not in ('127.0.0.1','localhost'):
    raise SystemExit('Run only against the local fictional portfolio demo.')
sys.argv = sys.argv[:1]

class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.http = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
    def request(self, path, data=None):
        payload = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            with self.http.open(ORIGIN+path, data=payload, timeout=15) as response:
                return response.status, response.read().decode('utf-8-sig'), response.headers
        except urllib.error.HTTPError as error:
            with error:
                return error.code, error.read().decode('utf-8-sig'), error.headers
    def csrf(self, path='/login.php'):
        code, body, _ = self.request(path)
        assert code == 200
        return re.search(r'name="csrf_token" value="([a-f0-9]+)"', body).group(1)
    def multipart(self, path, fields, filename, content):
        boundary='PortfolioBoundary'+str(time.time_ns())
        payload=b''
        for name,value in fields.items():
            payload+=f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode()
        payload+=f'--{boundary}\r\nContent-Disposition: form-data; name="document"; filename="{filename}"\r\nContent-Type: application/pdf\r\n\r\n'.encode()+content+f'\r\n--{boundary}--\r\n'.encode()
        request=urllib.request.Request(ORIGIN+path,data=payload,headers={'Content-Type':'multipart/form-data; boundary='+boundary})
        try:
            with self.http.open(request,timeout=15) as response:return response.status,response.read().decode()
        except urllib.error.HTTPError as error:
            with error:return error.code,error.read().decode()
    def login(self, username='reviewer'):
        token = self.csrf()
        before = next(cookie.value for cookie in self.jar if cookie.name == 'student_track')
        code, body, _ = self.request('/login.php', {'login':'1','username':username,'password':'PortfolioDemo!42','csrf_token':token})
        assert code == 200 and 'Recent student records' in body
        after = next(cookie.value for cookie in self.jar if cookie.name == 'student_track')
        assert before != after
        return token

class DemoChecks(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.client = Client(); cls.token = cls.client.login()
    def test_01_anonymous_student_lookup_rejected(self):
        self.assertEqual(Client().request('/get_student.php?id=1')[0],401)
    def test_02_session_regenerated_and_own_record_readable(self):
        self.assertEqual(json.loads(self.client.request('/get_student.php?id=1')[1])['student_no'],'DEMO-001')
    def test_03_other_user_record_is_not_disclosed(self):
        code, body, _ = self.client.request('/get_student.php?id=4')
        self.assertEqual(code,404); self.assertNotIn('PRIVATE-DEMO',body)
    def test_04_invalid_student_id_rejected(self):
        self.assertEqual(self.client.request('/get_student.php?id=nope')[0],400)
    def test_05_mutations_require_csrf(self):
        for endpoint, data in [('/profile.php',{'delete_student':'1','student_id':'1'}),('/settings.php',{'save_settings':'1'}),('/register.php',{'add_student':'1'}),('/creatuser.php',{'create_user':'1'}),('/logout.php',{})]:
            self.assertEqual(self.client.request(endpoint,data)[0],403,endpoint)
    def test_06_cross_user_deletion_rejected(self):
        self.assertEqual(self.client.request('/profile.php',{'delete_student':'1','student_id':'4','csrf_token':self.token})[0],403)
    def test_07_cross_user_document_download_rejected(self):
        self.assertEqual(self.client.request('/download_document.php?student_id=4&file=test.pdf')[0],403)
    def test_08_private_source_and_storage_not_public(self):
        for path in ['/.git/config','/database/schema.sql','/tools/setup-demo.php','/bootstrap.php','/db.php','/.private/student_docs/student_1/test.pdf','/.portfolio-demo/mysql-error.log']:
            self.assertIn(self.client.request(path)[0],(403,404),path)
    def test_09_exports_preserve_ownership_and_real_formats(self):
        for fmt, content_type in [('csv','text/csv'),('excel','application/xml'),('pdf','text/plain')]:
            code,body,headers=self.client.request('/export_students.php?format='+fmt)
            self.assertEqual(code,200);self.assertIn(content_type,headers['Content-Type']);self.assertNotIn('PRIVATE-DEMO',body)
            if fmt=='excel': self.assertIn('.xml',headers['Content-Disposition'])
    def test_10_read_pages_and_forms(self):
        for path in ['/dashboard.php','/studentlist.php','/profile.php','/register.php','/settings.php']:
            code,body,_=self.client.request(path)
            self.assertEqual(code,200,path);self.assertNotIn('Fatal error',body)
            self.assertIn('Portfolio demo',body)
            for form in re.findall(r'<form\b[^>]*method="POST"[^>]*>(.*?)</form>',body,re.I|re.S): self.assertIn('csrf_token',form,path)
    def test_11_add_edit_delete_persists(self):
        key='TEST-'+str(time.time_ns())
        data={'add_student':'1','csrf_token':self.token,'student_no':key,'lastname':'Verification','firstname':'Fictional','middle_initial':'','email':'fictional@example.test','birthdate':'2005-01-02','age':'21','sex':'Other','civil_status':'Single','nationality':'Filipino','address':'Fictional test address','contact_no':'09000000000','course':'BS Information Technology','year':'3rd Year','status':'Enrolled','bio':'Temporary automated verification record'}
        code,body,_=self.client.request('/register.php',data); self.assertEqual(code,200);self.assertIn('Student added successfully',body)
        _,profile,_=self.client.request('/profile.php?search='+urllib.parse.quote(key))
        record_id=re.search(r'name="student_id" value="(\d+)"',profile).group(1)
        update={'update_student':'1','student_id':record_id,'csrf_token':self.token,'fullname':'Fictional Verification Edited','email':'fictional@example.test','birthdate':'2005-01-02','age':'21','sex':'Other','civil_status':'Single','nationality':'Filipino','address':'Fictional test address','contact_no':'09000000000','course':'BS Information Technology','year':'3rd Year','status':'Enrolled','bio':'Updated verification record'}
        self.assertEqual(self.client.request('/profile.php?id='+record_id,update)[0],200)
        self.assertEqual(json.loads(self.client.request('/get_student.php?id='+record_id)[1])['fullname'],'Fictional Verification Edited')
        update['fullname']='=1+1'
        self.assertEqual(self.client.request('/profile.php?id='+record_id,update)[0],200)
        self.assertIn("'=1+1",self.client.request('/export_students.php?format=csv')[1])
        self.assertEqual(self.client.request('/profile.php',{'delete_student':'1','student_id':record_id,'csrf_token':self.token})[0],200)
        self.assertEqual(self.client.request('/get_student.php?id='+record_id)[0],404)
    def test_11b_documents_private_owned_validated_and_deletable(self):
        filename='verification-'+str(time.time_ns())+'.pdf'
        content=b'%PDF-1.4\n% Fictional portfolio verification document\n%%EOF'
        fields={'student_id':'1','csrf_token':self.token}
        code,body=self.client.multipart('/profile.php?id=1',fields,filename,content)
        self.assertEqual(code,200); self.assertIn('Document uploaded successfully',body)
        _,profile,_=self.client.request('/profile.php?id=1')
        link=next(html.unescape(link) for link in re.findall(r'href="(download_document.php[^\"]+)"',profile) if filename in link)
        self.assertEqual(self.client.request('/'+link)[1],content.decode())
        stored_name=urllib.parse.parse_qs(urllib.parse.urlsplit(link).query)['file'][0]
        self.assertIn(self.client.request('/.private/student_docs/student_1/'+stored_name)[0],(403,404))
        code,_=self.client.multipart('/profile.php?id=4',{'student_id':'4','csrf_token':self.token},filename,content)
        self.assertEqual(code,403)
        code,body=self.client.multipart('/profile.php?id=1',fields,'invalid.pdf',b'<?php echo "invalid"; ?>')
        self.assertEqual(code,200); self.assertIn('does not match',body)
        self.assertEqual(self.client.request('/profile.php?id=1',{'student_id':'1','delete_doc':'1','doc_name':stored_name,'csrf_token':self.token})[0],200)
        self.assertEqual(self.client.request('/'+link)[0],404)
    def test_12_logout_requires_post_and_revokes_current_session(self):
        client=Client();token=client.login('second-reviewer')
        self.assertEqual(client.request('/logout.php')[0],405)
        self.assertEqual(client.request('/logout.php',{'csrf_token':token})[0],200)
        self.assertEqual(client.request('/get_student.php?id=4')[0],401)

if __name__ == '__main__':
    unittest.main(verbosity=2)
