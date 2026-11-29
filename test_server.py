import http.client
import json
import tempfile
import threading
import unittest
from pathlib import Path

from server import create_server


class PortalTest(unittest.TestCase):
    def setUp(self):
        self.directory = tempfile.TemporaryDirectory()
        self.database = str(Path(self.directory.name) / "test.db")
        self.start_server()

    def start_server(self):
        self.server = create_server(0, self.database)
        self.thread = threading.Thread(target=self.server.serve_forever)
        self.thread.start()

    def stop_server(self):
        self.server.shutdown()
        self.thread.join()
        self.server.server_close()

    def tearDown(self):
        self.stop_server()
        self.directory.cleanup()

    def request(self, method, path, data=None, content_type="application/json"):
        connection = http.client.HTTPConnection("127.0.0.1", self.server.server_port)
        body = json.dumps(data) if data is not None else None
        connection.request(method, path, body, {"Content-Type": content_type})
        response = connection.getresponse()
        result = response.read()
        status = response.status
        connection.close()
        return status, json.loads(result)

    def test_all_resources_persist_after_restart(self):
        examples = {
            "alumni": {"name": "Avery", "year": "2018", "field": "Design", "location": "London"},
            "updates": {"author": "Avery", "content": "A new milestone"},
            "messages": {"author": "Avery", "content": "Hello alumni!"},
            "jobs": {"title": "Designer", "company": "Studio", "location": "Remote", "url": "https://example.com/job"},
        }
        for resource, data in examples.items():
            with self.subTest(resource=resource):
                self.assertEqual(self.request("POST", f"/api/{resource}", data)[0], 201)
        self.stop_server()
        self.start_server()
        for resource, data in examples.items():
            with self.subTest(resource=resource):
                status, rows = self.request("GET", f"/api/{resource}")
                self.assertEqual(status, 200)
                self.assertEqual(len(rows), 1)
                for key, value in data.items():
                    self.assertEqual(rows[0][key], value)

    def test_invalid_input_is_rejected(self):
        alumni = {"name": "Avery", "year": "20x8", "field": "Design", "location": "London"}
        job = {"title": "Designer", "company": "Studio", "location": "Remote", "url": "javascript:alert(1)"}
        self.assertEqual(self.request("POST", "/api/alumni", alumni)[0], 400)
        self.assertEqual(self.request("POST", "/api/jobs", job)[0], 400)
        self.assertEqual(self.request("POST", "/api/messages", {"author": " ", "content": "Hello"})[0], 400)
        self.assertEqual(self.request("POST", "/api/messages", {"author": "A", "content": "Hello"}, "text/plain")[0], 415)
        self.assertEqual(self.request("GET", "/api/unknown")[0], 404)
        self.assertEqual(self.request("GET", "/api/messages")[1], [])


if __name__ == "__main__":
    unittest.main()
