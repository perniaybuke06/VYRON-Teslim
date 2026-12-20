using System;
using System.Collections;
using System.Collections.Generic;
using System.Drawing;
using System.Linq;
using System.Net.Http;
using System.Net.Http.Headers;
using System.Text;
using System.Threading.Tasks;
using System.Web.Script.Serialization;
using System.Windows.Forms;

namespace VYRON.Desktop
{
    public partial class DashboardForm
    {
        private void ConfigureAuthorizationNavigation()
        {
            var roles = new Button { Text = "Roller ve yetkiler", Size = new Size(170, 44), Location = new Point(15, 155) };
            StyleAction(roles, Color.FromArgb(53, 91, 209));
            roles.Click += (s, e) =>
            {
                if (string.IsNullOrWhiteSpace(sessionToken)) { MessageBox.Show("Yeniden giriş yapın."); return; }
                using (var form = new AuthorizationWorkspace(sessionToken))
                    form.ShowDialog(this);
            };
            pnlMenu.Controls.Add(roles);
        }
    }

    internal sealed class AuthorizationRepository
    {
        private readonly string token;
        private static readonly HttpClient client = new HttpClient(new HttpClientHandler { AllowAutoRedirect = false }) { Timeout = TimeSpan.FromSeconds(15) };
        private const string BaseUrl = "http://localhost/vyron/api/";
        public AuthorizationRepository(string token) { this.token = token; }
        public async Task<Dictionary<string, object>> SendAsync(HttpMethod method, string endpoint, object payload = null)
        {
            var json = new JavaScriptSerializer();
            using (var request = new HttpRequestMessage(method, BaseUrl + endpoint))
            {
                request.Headers.Authorization = new AuthenticationHeaderValue("Bearer", token);
                if (payload != null)
                    request.Content = new StringContent(json.Serialize(payload), Encoding.UTF8, "application/json");
                using (var response = await client.SendAsync(request))
                {
                    var type = response.Content.Headers.ContentType;
                    if (type == null || type.MediaType != "application/json")
                        throw new InvalidOperationException("API JSON yanıtı vermedi. Apache ve API adresini kontrol edin.");
                    var result = json.DeserializeObject(await response.Content.ReadAsStringAsync()) as Dictionary<string, object>;
                    if (result == null || !response.IsSuccessStatusCode || !Flag(result, "success"))
                        throw new InvalidOperationException(result == null ? "API yanıtı okunamadı." : Value(result, "message", "İşlem reddedildi."));
                    return result;
                }
            }
        }
        public static string Value(Dictionary<string, object> row, string key, string fallback = "")
        {
            object value;
            return row != null && row.TryGetValue(key, out value) && value != null ? Convert.ToString(value) : fallback;
        }
        public static bool Flag(Dictionary<string, object> row, string key)
        {
            string v = Value(row, key);
            return v == "1" || string.Equals(v, "true", StringComparison.OrdinalIgnoreCase);
        }
        public static int Id(Dictionary<string, object> row)
        {
            int id;
            if (!int.TryParse(Value(row, "id"), out id) || id <= 0) throw new InvalidOperationException("Geçersiz kayıt kimliği.");
            return id;
        }
        public static List<Dictionary<string, object>> Rows(Dictionary<string, object> result, string key)
        {
            object value;
            if (!result.TryGetValue(key, out value) || !(value is IEnumerable))
                throw new InvalidOperationException("API kayıt listesini döndürmedi.");
            return ((IEnumerable)value).Cast<object>().OfType<Dictionary<string, object>>().ToList();
        }
    }

    internal sealed class AuthorizationWorkspace : Form
    {
        private readonly AuthorizationRepository repo;
        private readonly DataGridView roles = MakeGrid();
        private readonly DataGridView permissions = MakeGrid();
        private readonly Label status = new Label { Dock = DockStyle.Fill, TextAlign = ContentAlignment.MiddleLeft };
        private readonly TabControl tabs = new TabControl { Dock = DockStyle.Fill };
        private bool busy;
        public AuthorizationWorkspace(string token)
        {
            repo = new AuthorizationRepository(token);
            Text = "VYRON | Rol ve yetki yönetimi";
            StartPosition = FormStartPosition.CenterParent;
            ClientSize = new Size(950, 590);
            MinimumSize = new Size(800, 500);
            Font = new Font("Segoe UI", 10);
            BackColor = Color.FromArgb(245, 247, 250);
            var layout = new TableLayoutPanel { Dock = DockStyle.Fill, RowCount = 2, ColumnCount = 1, Padding = new Padding(16) };
            layout.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
            layout.RowStyles.Add(new RowStyle(SizeType.Absolute, 34));
            layout.Controls.Add(tabs, 0, 0);
            layout.Controls.Add(status, 0, 1);
            Controls.Add(layout);
            roles.Columns.Add("id", "ID");
            roles.Columns.Add("key", "Rol kodu");
            roles.Columns.Add("name", "Rol adı");
            roles.Columns.Add("system", "Sistem rolü");
            roles.Columns.Add("users", "Kullanıcı");
            roles.Columns.Add("permissions", "Yetki");
            permissions.Columns.Add("id", "ID");
            permissions.Columns.Add("key", "Yetki kodu");
            permissions.Columns.Add("name", "Yetki adı");
            permissions.Columns.Add("desc", "Açıklama");
            permissions.Columns.Add("roles", "Rol sayısı");
            var rolePage = MakePage("Roller", roles,
                ActionButton("Yenile", () => RefreshRoles()),
                ActionButton("Yeni rol", () => EditRole(null)),
                ActionButton("Düzenle", () => EditRole(SelectedRole())),
                ActionButton("Sil", DeleteRole),
                ActionButton("Rol yetkileri", EditRolePermissions),
                ActionButton("Rol ata / kaldır", AssignRole));
            var permissionPage = MakePage("Yetki kataloğu", permissions, ActionButton("Yenile", RefreshPermissions));
            tabs.TabPages.Add(rolePage);
            tabs.TabPages.Add(permissionPage);
            tabs.SelectedIndexChanged += async (s, e) => { if (tabs.SelectedIndex == 1) await Run(RefreshPermissions); };
            Shown += async (s, e) => await Run(RefreshRoles);
        }
        private static DataGridView MakeGrid()
        {
            return new DataGridView
            {
                Dock = DockStyle.Fill, ReadOnly = true, MultiSelect = false, AutoSizeColumnsMode = DataGridViewAutoSizeColumnsMode.Fill,
                SelectionMode = DataGridViewSelectionMode.FullRowSelect, AllowUserToAddRows = false,
                AllowUserToDeleteRows = false, RowHeadersVisible = false, BackgroundColor = Color.White
            };
        }
        private TabPage MakePage(string title, DataGridView grid, params Button[] buttons)
        {
            var page = new TabPage(title);
            var panel = new TableLayoutPanel { Dock = DockStyle.Fill, ColumnCount = 1, RowCount = 2, Padding = new Padding(10) };
            panel.RowStyles.Add(new RowStyle(SizeType.Absolute, 76));
            panel.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
            var actions = new FlowLayoutPanel { Dock = DockStyle.Fill, WrapContents = true, AutoScroll = true };
            actions.Controls.AddRange(buttons);
            panel.Controls.Add(actions, 0, 0);
            panel.Controls.Add(grid, 0, 1);
            page.Controls.Add(panel);
            return page;
        }
        private Button ActionButton(string text, Func<Task> action)
        {
            var b = new Button { Text = text, AutoSize = true, Height = 34, BackColor = Color.FromArgb(53, 91, 209), ForeColor = Color.White, FlatStyle = FlatStyle.Flat };
            b.Click += async (s, e) => await Run(action);
            return b;
        }
        private async Task Run(Func<Task> operation)
        {
            if (busy) return;
            busy = true; tabs.Enabled = false; status.ForeColor = Color.DimGray; status.Text = "İşlem yapılıyor...";
            try { await operation(); if (!IsDisposed) { status.ForeColor = Color.DarkGreen; status.Text = "Hazır."; } }
            catch (Exception ex) { if (!IsDisposed) { status.ForeColor = Color.Firebrick; status.Text = ex.Message; MessageBox.Show(this, ex.Message, "VYRON", MessageBoxButtons.OK, MessageBoxIcon.Warning); } }
            finally { busy = false; if (!IsDisposed) tabs.Enabled = true; }
        }
        private async Task RefreshRoles()
        {
            var data = AuthorizationRepository.Rows(await repo.SendAsync(HttpMethod.Get, "roles/list.php"), "roles");
            roles.Rows.Clear();
            foreach (var r in data)
            {
                var i = roles.Rows.Add(AuthorizationRepository.Id(r), V(r, "role_key"), V(r, "name"),
                    AuthorizationRepository.Flag(r, "is_system") ? "Evet" : "Hayır", V(r, "user_count"), V(r, "permission_count"));
                roles.Rows[i].Tag = r;
            }
        }
        private async Task RefreshPermissions()
        {
            var data = AuthorizationRepository.Rows(await repo.SendAsync(HttpMethod.Get, "permissions/list.php"), "permissions");
            permissions.Rows.Clear();
            foreach (var p in data)
                permissions.Rows.Add(AuthorizationRepository.Id(p), V(p, "permission_key"), V(p, "name"), V(p, "description"), V(p, "role_count"));
        }
        private static string V(Dictionary<string, object> row, string key) { return AuthorizationRepository.Value(row, key); }
        private Dictionary<string, object> SelectedRole()
        {
            if (roles.SelectedRows.Count != 1) throw new InvalidOperationException("Önce bir rol seçin.");
            return (Dictionary<string, object>)roles.SelectedRows[0].Tag;
        }
        private void EnsureEditable(Dictionary<string, object> role)
        {
            if (AuthorizationRepository.Flag(role, "is_system")) throw new InvalidOperationException("Sistem rolleri düzenlenemez veya silinemez.");
        }
        private async Task EditRole(Dictionary<string, object> role)
        {
            bool create = role == null;
            if (!create) EnsureEditable(role);
            using (var dialog = new Form { Text = create ? "Yeni rol" : "Rolü düzenle", StartPosition = FormStartPosition.CenterParent, ClientSize = new Size(460, 240), FormBorderStyle = FormBorderStyle.FixedDialog, MaximizeBox = false, MinimizeBox = false })
            {
                var key = new TextBox { Text = V(role, "role_key"), ReadOnly = !create, MaxLength = 50, Width = 270 };
                var name = new TextBox { Text = V(role, "name"), MaxLength = 100, Width = 270 };
                var desc = new TextBox { Text = V(role, "description"), MaxLength = 255, Width = 270 };
                var panel = new TableLayoutPanel { Dock = DockStyle.Fill, Padding = new Padding(12), ColumnCount = 2, RowCount = 4 };
                panel.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 130));
                panel.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
                panel.Controls.Add(new Label { Text = "Rol kodu", AutoSize = true }, 0, 0); panel.Controls.Add(key, 1, 0);
                panel.Controls.Add(new Label { Text = "Rol adı", AutoSize = true }, 0, 1); panel.Controls.Add(name, 1, 1);
                panel.Controls.Add(new Label { Text = "Açıklama", AutoSize = true }, 0, 2); panel.Controls.Add(desc, 1, 2);
                var save = new Button { Text = "Kaydet", DialogResult = DialogResult.OK, Width = 110 };
                panel.Controls.Add(save, 1, 3); dialog.Controls.Add(panel); dialog.AcceptButton = save;
                if (dialog.ShowDialog(this) != DialogResult.OK) return;
                if (name.Text.Trim().Length == 0 || (create && !System.Text.RegularExpressions.Regex.IsMatch(key.Text.Trim(), "^[a-z][a-z0-9_]{2,49}$")))
                    throw new InvalidOperationException("Rol adı zorunlu; rol kodu küçük harf, rakam ve alt çizgi içermeli (3–50 karakter).");
                if (create)
                    await repo.SendAsync(HttpMethod.Post, "roles/create.php", new { role_key = key.Text.Trim(), name = name.Text.Trim(), description = desc.Text.Trim() });
                else
                    await repo.SendAsync(HttpMethod.Put, "roles/update.php", new { id = AuthorizationRepository.Id(role), name = name.Text.Trim(), description = desc.Text.Trim() });
            }
            await RefreshRoles();
        }
        private async Task DeleteRole()
        {
            var role = SelectedRole(); EnsureEditable(role);
            if (MessageBox.Show(this, V(role, "name") + " rolü silinsin mi?", "Silme onayı", MessageBoxButtons.YesNo, MessageBoxIcon.Warning, MessageBoxDefaultButton.Button2) != DialogResult.Yes) return;
            await repo.SendAsync(HttpMethod.Delete, "roles/delete.php", new { id = AuthorizationRepository.Id(role) });
            await RefreshRoles();
        }
        private async Task EditRolePermissions()
        {
            var role = SelectedRole();
            var roleId = AuthorizationRepository.Id(role);
            bool editable = !AuthorizationRepository.Flag(role, "is_system");
            var data = AuthorizationRepository.Rows(await repo.SendAsync(HttpMethod.Get, "roles/permissions.php?role_id=" + roleId), "permissions");
            using (var dialog = new Form { Text = V(role, "name") + " | Yetkiler", ClientSize = new Size(570, 460), StartPosition = FormStartPosition.CenterParent })
            {
                var list = new CheckedListBox { Dock = DockStyle.Fill, CheckOnClick = true, Enabled = editable };
                foreach (var p in data) list.Items.Add(V(p, "permission_key") + " — " + V(p, "name"), AuthorizationRepository.Flag(p, "assigned"));
                var save = new Button { Text = editable ? "Yetkileri kaydet" : "Kapat", Dock = DockStyle.Bottom, Height = 42, DialogResult = DialogResult.OK };
                dialog.Controls.Add(list); dialog.Controls.Add(save); dialog.AcceptButton = save;
                if (dialog.ShowDialog(this) != DialogResult.OK || !editable) return;
                if (MessageBox.Show(this, "Seçilen yetkiler bu rolün mevcut yetki listesinin yerine geçecek. Onaylıyor musunuz?", "Yetki değişikliği", MessageBoxButtons.YesNo, MessageBoxIcon.Warning, MessageBoxDefaultButton.Button2) != DialogResult.Yes) return;
                var ids = list.CheckedIndices.Cast<int>().Select(i => AuthorizationRepository.Id(data[i])).ToArray();
                await repo.SendAsync(HttpMethod.Put, "roles/permissions.php", new { role_id = roleId, permission_ids = ids });
            }
            await RefreshRoles();
        }
        private async Task AssignRole()
        {
            var role = SelectedRole(); int roleId = AuthorizationRepository.Id(role);
            using (var dialog = new Form { Text = "Rol ata / kaldır: " + V(role, "name"), ClientSize = new Size(420, 155), StartPosition = FormStartPosition.CenterParent, FormBorderStyle = FormBorderStyle.FixedDialog })
            {
                var id = new TextBox { Width = 200, MaxLength = 10 };
                var label = new Label { Text = "Kullanıcı yönetimindeki kayıt ID'si:", AutoSize = true };
                var assign = new Button { Text = "Rol ata", DialogResult = DialogResult.Yes, AutoSize = true };
                var remove = new Button { Text = "Rolü kaldır", DialogResult = DialogResult.No, AutoSize = true };
                var panel = new FlowLayoutPanel { Dock = DockStyle.Fill, Padding = new Padding(12), FlowDirection = FlowDirection.TopDown, WrapContents = false };
                var buttons = new FlowLayoutPanel { AutoSize = true }; buttons.Controls.Add(assign); buttons.Controls.Add(remove);
                panel.Controls.Add(label); panel.Controls.Add(id); panel.Controls.Add(buttons); dialog.Controls.Add(panel);
                var result = dialog.ShowDialog(this);
                if (result != DialogResult.Yes && result != DialogResult.No) return;
                int userId;
                if (!int.TryParse(id.Text, out userId) || userId <= 0) throw new InvalidOperationException("Geçerli bir kullanıcı ID'si girin.");
                bool adding = result == DialogResult.Yes;
                if (MessageBox.Show(this, "Kullanıcı ID " + userId + " için " + V(role, "name") + (adding ? " rolü atanacak." : " rolü kaldırılacak.") + " Onaylıyor musunuz?", "Rol değişikliği", MessageBoxButtons.YesNo, MessageBoxIcon.Warning, MessageBoxDefaultButton.Button2) != DialogResult.Yes) return;
                await repo.SendAsync(adding ? HttpMethod.Post : HttpMethod.Delete, adding ? "roles/assign.php" : "roles/remove.php", new { user_id = userId, role_id = roleId });
            }
            await RefreshRoles();
        }
    }
}
