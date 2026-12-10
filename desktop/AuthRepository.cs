using System;
using System.Net.Http;
using System.Text;
using System.Threading.Tasks;
using System.Web.Script.Serialization;

namespace VYRON.Desktop
{
    public sealed class LoginResponse
    {
        public bool success { get; set; }
        public string message { get; set; }
        public string token { get; set; }
    }

    public sealed class AuthRepository
    {
        private static readonly HttpClient client = new HttpClient(
            new HttpClientHandler { AllowAutoRedirect = false })
        {
            Timeout = TimeSpan.FromSeconds(10)
        };

        public async Task<LoginResponse> LoginAsync(string username, string password)
        {
            var json = new JavaScriptSerializer();
            string body = json.Serialize(new { username, password });

            using (var content = new StringContent(body, Encoding.UTF8, "application/json"))
            using (var response = await client.PostAsync(
                "http://localhost/vyron/api/auth/login.php", content))
            {
                var type = response.Content.Headers.ContentType;
                if (type == null || type.MediaType != "application/json")
                    throw new InvalidOperationException("PHP API, JSON yanıtı göndermedi.");

                string reply = await response.Content.ReadAsStringAsync();
                var result = json.Deserialize<LoginResponse>(reply);
                if (result == null)
                    throw new InvalidOperationException("PHP API boş yanıt döndürdü.");

                result.success = response.IsSuccessStatusCode && result.success;
                return result;
            }
        }
    }
}