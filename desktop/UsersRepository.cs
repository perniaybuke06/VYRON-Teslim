using System;
using System.Collections.Generic;
using System.Net;
using System.Net.Http;
using System.Net.Http.Headers;
using System.Threading.Tasks;
using System.Web.Script.Serialization;

namespace VYRON.Desktop
{
    public sealed class UserRow
    {
        public int id { get; set; }
        public string username { get; set; }
        public string email { get; set; }
        public string status { get; set; }
    }

    public sealed class UsersResponse
    {
        public bool success { get; set; }
        public List<UserRow> users { get; set; }
    }

    public sealed class UsersRepository
    {
        private static readonly HttpClient client = new HttpClient(
            new HttpClientHandler { AllowAutoRedirect = false })
        {
            Timeout = TimeSpan.FromSeconds(10)
        };
        public sealed class CreateUserResponse
        {
            public bool success { get; set; }
            public string message { get; set; }
        }

        public async Task<CreateUserResponse> CreateAsync(
            string token, string firstName, string lastName,
            string username, string email, string password)
        {
            var json = new JavaScriptSerializer();
            var body = json.Serialize(new
            {
                first_name = firstName,
                last_name = lastName,
                username,
                email,
                password
            });

            using (var request = new HttpRequestMessage(HttpMethod.Post,
                "http://localhost/vyron/api/users/create.php"))
            {
                request.Headers.Authorization =
                    new AuthenticationHeaderValue("Bearer", token);
                request.Content = new StringContent(
                    body, System.Text.Encoding.UTF8, "application/json");

                using (var response = await client.SendAsync(request))
                {
                    if ((int)response.StatusCode >= 500)
                        throw new InvalidOperationException();

                    var type = response.Content.Headers.ContentType;
                    if (type == null || type.MediaType != "application/json")
                        throw new InvalidOperationException();

                    var result = json.Deserialize<CreateUserResponse>(
                        await response.Content.ReadAsStringAsync());

                    if (result == null)
                        throw new InvalidOperationException();

                    result.success = response.IsSuccessStatusCode && result.success;
                    return result;
                }
            }
        }
     

        public sealed class EditResponse
        {
            public bool success { get; set; }
            public string message { get; set; }
            public UserDetail user { get; set; }
        }

        public async Task<EditResponse> SendEditAsync(
           HttpMethod method, string path, string token, object user = null)
        {
            var json = new JavaScriptSerializer();
            using (var request = new HttpRequestMessage(method,
                "http://localhost/vyron/api/users/" + path))
            {
                request.Headers.Authorization =
                    new AuthenticationHeaderValue("Bearer", token);

                if (user != null)
                    request.Content = new StringContent(json.Serialize(user),
                        System.Text.Encoding.UTF8, "application/json");

                using (var response = await client.SendAsync(request))
                {
                    var type = response.Content.Headers.ContentType;
                    if (type == null || type.MediaType != "application/json")
                        throw new InvalidOperationException("PHP geçerli bir JSON yanıtı göndermedi.");

                    var result = json.Deserialize<EditResponse>(
                        await response.Content.ReadAsStringAsync());

                    if (result == null)
                        throw new InvalidOperationException("Sunucudan boş yanıt geldi.");

                    result.success = response.IsSuccessStatusCode && result.success;
                    return result;
                }
            }
        }
        public sealed class SearchUserRow
        {
            public int id { get; set; }
            public string username { get; set; }
            public string email { get; set; }
            public string first_name { get; set; }
            public string last_name { get; set; }
            public string status { get; set; }
        }

        public sealed class SearchResponse
        {
            public bool success { get; set; }
            public string message { get; set; }
            public int total { get; set; }
            public int page { get; set; }
            public int total_pages { get; set; }
            public List<SearchUserRow> users { get; set; }
        }

        public async Task<SearchResponse> SearchAsync(
            string token, string query, string status, int page, int limit)
        {
            string url = "http://localhost/vyron/api/users/search.php?q=" +
                Uri.EscapeDataString(query ?? "") +
                "&status=" + Uri.EscapeDataString(status ?? "") +
                "&page=" + page + "&limit=" + limit;

            using (var request = new HttpRequestMessage(HttpMethod.Get, url))
            {
                request.Headers.Authorization =
                    new AuthenticationHeaderValue("Bearer", token);

                using (var response = await client.SendAsync(request))
                {
                    if (response.StatusCode == HttpStatusCode.Unauthorized)
                        throw new InvalidOperationException("Oturum geçersiz. Yeniden giriş yap.");

                    if (response.StatusCode == HttpStatusCode.Forbidden)
                        throw new InvalidOperationException("Kullanıcıları görüntüleme yetkin yok.");

                    var type = response.Content.Headers.ContentType;
                    if (type == null || type.MediaType != "application/json")
                        throw new InvalidOperationException("Sunucu geçerli JSON yanıtı göndermedi.");

                    var result = new JavaScriptSerializer().Deserialize<SearchResponse>(
                        await response.Content.ReadAsStringAsync());

                    if (result == null || !result.success || !response.IsSuccessStatusCode ||
                        result.users == null)
                        throw new InvalidOperationException(
                            result == null ? "Arama sonucu alınamadı." :
                            result.message ?? "Arama sonucu alınamadı.");

                    return result;
                }
            }
        }

        public async Task<List<UserRow>> ListAsync(string token)
        {
            using (var request = new HttpRequestMessage(HttpMethod.Get,
                "http://localhost/vyron/api/users/list.php"))
            {
                request.Headers.Authorization =
                    new AuthenticationHeaderValue("Bearer", token);

                using (var response = await client.SendAsync(request))
                {
                    if (response.StatusCode == HttpStatusCode.Unauthorized)
                        throw new InvalidOperationException("Oturum geçersiz. Yeniden giriş yap.");

                    if (response.StatusCode == HttpStatusCode.Forbidden)
                        throw new InvalidOperationException("Bu hesabın kullanıcıları listeleme yetkisi yok.");

                    response.EnsureSuccessStatusCode();
                    string json = await response.Content.ReadAsStringAsync();
                    var result = new JavaScriptSerializer().Deserialize<UsersResponse>(json);

                    if (result == null || !result.success || result.users == null)
                        throw new InvalidOperationException("PHP kullanıcı listesini döndürmedi.");

                    return result.users;
                }
            }
        }
    }
}