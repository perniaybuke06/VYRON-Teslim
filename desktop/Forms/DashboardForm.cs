using System;
using System.Collections.Generic;
using System.ComponentModel;
using System.Data;
using System.Drawing;
using System.Linq;
using System.Text;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace VYRON.Desktop
{
    public partial class DashboardForm : Form
    {
        public DashboardForm()
        {
            InitializeComponent();
        }

        private async void DashboardForm_Load(object sender, EventArgs e)
        {
            if (LicenseManager.UsageMode == LicenseUsageMode.Designtime) return;
            ConfigureUsersWorkspace();
            if (!string.IsNullOrWhiteSpace(sessionToken))
                await LoadUsersAsync(1, true);
        }
        private readonly string sessionToken;

        public DashboardForm(string token) : this()
        {
            sessionToken = token;
        }

        private async void btnUsers_Click(object sender, EventArgs e)
        {
            await LoadUsersAsync(currentPage, false);
        }

        private readonly TextBox txtSearch = new TextBox();
        private readonly ComboBox cboStatus = new ComboBox();
        private readonly Button btnSearch = new Button();
        private readonly Button btnClear = new Button();
        private readonly Button btnPrevious = new Button();
        private readonly Button btnNext = new Button();
        private readonly Label lblPage = new Label();
        private readonly UsersRepository userRepository = new UsersRepository();
        private const int PageSize = 25;
        private int currentPage = 1;
        private int totalPages = 0;
        private string activeQuery = "";
        private string activeStatus = "";
        private bool loadingUsers;

        private void StyleAction(Button button, Color color)
        {
            button.BackColor = color;
            button.ForeColor = Color.White;
            button.FlatStyle = FlatStyle.Flat;
            button.FlatAppearance.BorderSize = 0;
            button.Font = new Font("Segoe UI", 10F, FontStyle.Bold);
            button.Height = 36;
            button.Cursor = Cursors.Hand;
        }

        private void ConfigureUsersWorkspace()
        {
            SuspendLayout();
            try
            {
                Font = new Font("Segoe UI", 10F);
                BackColor = Color.FromArgb(245, 247, 250);
                ClientSize = new Size(1100, 680);
                MinimumSize = new Size(900, 580);
                pnlMenu.Width = 200;
                pnlMenu.BackColor = Color.FromArgb(20, 30, 52);
                btnUsers.Text = "Kullanıcılar / Yenile";
                btnUsers.Size = new Size(170, 44);
                btnUsers.Location = new Point(15, 100);
                StyleAction(btnUsers, Color.FromArgb(53, 91, 209));
                ConfigureAuthorizationNavigation();
                ConfigureDocumentsNavigation();

                var main = new TableLayoutPanel
                {
                    Dock = DockStyle.Fill,
                    ColumnCount = 1,
                    RowCount = 6,
                    Padding = new Padding(20),
                    BackColor = BackColor
                };
                main.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
                main.RowStyles.Add(new RowStyle(SizeType.Absolute, 52));
                main.RowStyles.Add(new RowStyle(SizeType.Absolute, 34));
                main.RowStyles.Add(new RowStyle(SizeType.Absolute, 48));
                main.RowStyles.Add(new RowStyle(SizeType.Absolute, 48));
                main.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
                main.RowStyles.Add(new RowStyle(SizeType.Absolute, 48));

                label2.Text = "Kullanıcı yönetimi";
                label2.AutoSize = false;
                label2.Dock = DockStyle.Fill;
                label2.Font = new Font("Segoe UI", 22F, FontStyle.Bold);
                label2.ForeColor = Color.FromArgb(26, 38, 64);
                label3.Text = "Hesapları ara, filtrele ve yönet.";
                label3.AutoSize = false;
                label3.Dock = DockStyle.Fill;
                label3.Font = new Font("Segoe UI", 10F);
                main.Controls.Add(label2, 0, 0);
                main.Controls.Add(label3, 0, 1);

                var actions = new FlowLayoutPanel
                {
                    Dock = DockStyle.Fill,
                    WrapContents = false,
                    Margin = new Padding(0)
                };
                btnAddUser.Text = "Yeni kullanıcı";
                btnEditUser.Text = "Düzenle";
                btnDeleteUser.Text = "Sil";
                StyleAction(btnAddUser, Color.FromArgb(53, 91, 209));
                StyleAction(btnEditUser, Color.FromArgb(69, 84, 113));
                StyleAction(btnDeleteUser, Color.FromArgb(183, 48, 64));
                btnAddUser.Width = 155;
                btnEditUser.Width = 110;
                btnDeleteUser.Width = 90;
                actions.Controls.AddRange(new Control[] { btnAddUser, btnEditUser, btnDeleteUser });
                main.Controls.Add(actions, 0, 2);

                var filters = new TableLayoutPanel
                {
                    Dock = DockStyle.Fill,
                    ColumnCount = 5,
                    RowCount = 1,
                    Margin = new Padding(0)
                };
                filters.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 62));
                filters.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
                filters.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 128));
                filters.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 78));
                filters.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 92));
                var searchLabel = new Label
                {
                    Text = "Arama:",
                    Dock = DockStyle.Fill,
                    TextAlign = ContentAlignment.MiddleLeft
                };
                txtSearch.Dock = DockStyle.Fill;
                txtSearch.MaxLength = 190;
                txtSearch.Margin = new Padding(3, 9, 6, 3);
                txtSearch.AccessibleName = "Kullanıcı adı, e-posta, ad veya soyad";
                cboStatus.DropDownStyle = ComboBoxStyle.DropDownList;
                cboStatus.Items.AddRange(new object[] { "Tüm durumlar", "Aktif", "Pasif" });
                cboStatus.SelectedIndex = 0;
                cboStatus.Dock = DockStyle.Fill;
                cboStatus.Margin = new Padding(3, 9, 6, 3);
                btnSearch.Text = "Ara";
                btnClear.Text = "Temizle";
                StyleAction(btnSearch, Color.FromArgb(53, 91, 209));
                StyleAction(btnClear, Color.FromArgb(69, 84, 113));
                btnSearch.Dock = DockStyle.Fill;
                btnClear.Dock = DockStyle.Fill;
                btnSearch.Click += async (s, e) => await LoadUsersAsync(1, true);
                btnClear.Click += async (s, e) =>
                {
                    txtSearch.Clear();
                    cboStatus.SelectedIndex = 0;
                    await LoadUsersAsync(1, true);
                };
                txtSearch.KeyDown += async (s, e) =>
                {
                    if (e.KeyCode == Keys.Enter)
                    {
                        e.SuppressKeyPress = true;
                        await LoadUsersAsync(1, true);
                    }
                };
                filters.Controls.Add(searchLabel, 0, 0);
                filters.Controls.Add(txtSearch, 1, 0);
                filters.Controls.Add(cboStatus, 2, 0);
                filters.Controls.Add(btnSearch, 3, 0);
                filters.Controls.Add(btnClear, 4, 0);
                main.Controls.Add(filters, 0, 3);

                dgvUsers.Dock = DockStyle.Fill;
                dgvUsers.Margin = new Padding(0, 5, 0, 5);
                dgvUsers.BorderStyle = BorderStyle.None;
                dgvUsers.CellBorderStyle = DataGridViewCellBorderStyle.SingleHorizontal;
                dgvUsers.GridColor = Color.FromArgb(229, 233, 240);
                dgvUsers.EnableHeadersVisualStyles = false;
                dgvUsers.ColumnHeadersDefaultCellStyle.BackColor = Color.FromArgb(225, 232, 246);
                dgvUsers.ColumnHeadersDefaultCellStyle.ForeColor = Color.FromArgb(26, 38, 64);
                dgvUsers.ColumnHeadersDefaultCellStyle.Font = new Font("Segoe UI", 10F, FontStyle.Bold);
                dgvUsers.ColumnHeadersHeightSizeMode = DataGridViewColumnHeadersHeightSizeMode.EnableResizing;
                dgvUsers.ColumnHeadersHeight = 40;
                dgvUsers.RowTemplate.Height = 34;
                dgvUsers.DefaultCellStyle.SelectionBackColor = Color.FromArgb(218, 229, 255);
                dgvUsers.DefaultCellStyle.SelectionForeColor = Color.FromArgb(26, 38, 64);
                dgvUsers.AlternatingRowsDefaultCellStyle.BackColor = Color.FromArgb(247, 249, 252);
                dgvUsers.AllowUserToDeleteRows = false;
                dgvUsers.Columns.Clear();
                // The existing edit/delete handlers use ID and username at indices 0 and 1.
                dgvUsers.Columns.Add("id", "ID");
                dgvUsers.Columns.Add("username", "Kullanıcı adı");
                dgvUsers.Columns.Add("email", "E-posta");
                dgvUsers.Columns.Add("status", "Durum");
                dgvUsers.Columns.Add("full_name", "Ad soyad");
                dgvUsers.Columns["id"].FillWeight = 35;
                dgvUsers.Columns["username"].FillWeight = 95;
                dgvUsers.Columns["email"].FillWeight = 160;
                dgvUsers.Columns["status"].FillWeight = 65;
                dgvUsers.Columns["full_name"].FillWeight = 120;
                foreach (DataGridViewColumn column in dgvUsers.Columns)
                    column.SortMode = DataGridViewColumnSortMode.NotSortable;
                main.Controls.Add(dgvUsers, 0, 4);

                var footer = new TableLayoutPanel
                {
                    Dock = DockStyle.Fill,
                    ColumnCount = 3,
                    RowCount = 1,
                    Margin = new Padding(0)
                };
                footer.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 105));
                footer.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
                footer.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 105));
                btnPrevious.Text = "Önceki";
                btnNext.Text = "Sonraki";
                StyleAction(btnPrevious, Color.FromArgb(69, 84, 113));
                StyleAction(btnNext, Color.FromArgb(69, 84, 113));
                btnPrevious.Dock = DockStyle.Fill;
                btnNext.Dock = DockStyle.Fill;
                btnPrevious.Enabled = false;
                btnNext.Enabled = false;
                btnPrevious.Click += async (s, e) => await LoadUsersAsync(currentPage - 1, false);
                btnNext.Click += async (s, e) => await LoadUsersAsync(currentPage + 1, false);
                lblPage.Dock = DockStyle.Fill;
                lblPage.TextAlign = ContentAlignment.MiddleCenter;
                lblPage.Text = "Kullanıcılar yüklenmedi";
                footer.Controls.Add(btnPrevious, 0, 0);
                footer.Controls.Add(lblPage, 1, 0);
                footer.Controls.Add(btnNext, 2, 0);
                main.Controls.Add(footer, 0, 5);

                Controls.Add(main);
                main.BringToFront();
            }
            finally { ResumeLayout(true); }
        }

        private async Task LoadUsersAsync(int requestedPage, bool newSearch)
        {
            if (loadingUsers || IsDisposed) return;
            if (string.IsNullOrWhiteSpace(sessionToken))
            {
                MessageBox.Show("Oturum anahtarı yok. Yeniden giriş yap.");
                return;
            }

            string query = newSearch ? txtSearch.Text.Trim() : activeQuery;
            string status = newSearch
                ? (cboStatus.SelectedIndex == 1 ? "1" : cboStatus.SelectedIndex == 2 ? "0" : "")
                : activeStatus;
            loadingUsers = true;
            btnUsers.Enabled = btnSearch.Enabled = btnClear.Enabled = false;
            txtSearch.Enabled = cboStatus.Enabled = false;
            btnAddUser.Enabled = btnEditUser.Enabled = btnDeleteUser.Enabled = false;
            btnPrevious.Enabled = btnNext.Enabled = false;
            lblPage.Text = "Yükleniyor...";

            try
            {
                var result = await userRepository.SearchAsync(
                    sessionToken, query, status, Math.Max(1, requestedPage), PageSize);

                // If deletion removed the last row of a page, return to the last existing page.
                if (result.total_pages > 0 && result.page > result.total_pages)
                    result = await userRepository.SearchAsync(
                        sessionToken, query, status, result.total_pages, PageSize);

                if (IsDisposed) return;
                activeQuery = query;
                activeStatus = status;
                currentPage = Math.Max(1, result.page);
                totalPages = result.total_pages;
                dgvUsers.Rows.Clear();
                foreach (var user in result.users)
                {
                    string displayStatus = user.status == "1" ? "Aktif" :
                        user.status == "0" ? "Pasif" : user.status ?? "-";
                    dgvUsers.Rows.Add(user.id, user.username, user.email, displayStatus,
                        ((user.first_name ?? "") + " " + (user.last_name ?? "")).Trim());
                }
                dgvUsers.ClearSelection();
                lblPage.Text = result.total == 0 ? "Sonuç bulunamadı" :
                    string.Format("Sayfa {0}/{1}  •  {2} kullanıcı", currentPage, totalPages, result.total);
            }
            catch (Exception ex)
            {
                if (IsDisposed) return;
                currentPage = 1;
                totalPages = 0;
                dgvUsers.Rows.Clear();
                lblPage.Text = "Kullanıcı listesi alınamadı";
                MessageBox.Show(this,
                    ex is InvalidOperationException ? ex.Message :
                    "Sunucuya ulaşılamadı veya yanıt okunamadı. Apache ve API bağlantısını kontrol et.",
                    "VYRON", MessageBoxButtons.OK, MessageBoxIcon.Warning);
            }
            finally
            {
                loadingUsers = false;
                if (!IsDisposed)
                {
                    btnUsers.Enabled = btnSearch.Enabled = btnClear.Enabled = true;
                    txtSearch.Enabled = cboStatus.Enabled = true;
                    btnAddUser.Enabled = btnEditUser.Enabled = btnDeleteUser.Enabled = true;
                    btnPrevious.Enabled = currentPage > 1 && totalPages > 0;
                    btnNext.Enabled = currentPage < totalPages;
                }
            }
        }

        private void btnAddUser_Click(object sender, EventArgs e)
        {
            using (var form = new AddUsersForm(sessionToken))
            {
                if (form.ShowDialog(this) == DialogResult.OK)
                    btnUsers.PerformClick();
            }
        }

        private async void btnEditUser_Click(object sender, EventArgs e)
        {
            int id;
            if (dgvUsers.SelectedRows.Count != 1 ||
                !int.TryParse(Convert.ToString(dgvUsers.SelectedRows[0].Cells[0].Value), out id))
            {
                MessageBox.Show("Önce tablodan bir kullanıcı seç.");
                return;
            }

            var button = (Button)sender;
            button.Enabled = false;

            try
            {
                var result = await new UsersRepository().SendEditAsync(
                    System.Net.Http.HttpMethod.Get, "detail.php?id=" + id, sessionToken);

                if (!result.success || result.user == null)
                {
                    MessageBox.Show(result.message ?? "Kullanıcı bilgileri alınamadı.");
                    return;
                }

                using (var form = new EditUserForm(sessionToken, result.user))
                {
                    if (form.ShowDialog(this) == DialogResult.OK)
                        btnUsers.PerformClick();
                }
            }
            catch (Exception ex) when (
                ex is System.Net.Http.HttpRequestException ||
                ex is System.Threading.Tasks.TaskCanceledException ||
                ex is InvalidOperationException ||
                ex is ArgumentException)
            {
                MessageBox.Show("Kullanıcı bilgileri alınamadı. XAMPP'ı kontrol et.");
            }
            finally
            {
                button.Enabled = true;
            }
        }
        private async void button1_Click(object sender, EventArgs e)
        {
            int id;
            if (dgvUsers.SelectedRows.Count != 1 ||
                !int.TryParse(Convert.ToString(dgvUsers.SelectedRows[0].Cells[0].Value), out id))
            {
                MessageBox.Show("Önce tablodan bir kullanıcı seç.");
                return;
            }

            var username = Convert.ToString(dgvUsers.SelectedRows[0].Cells[1].Value);
            var answer = MessageBox.Show(
                this, username + " adlı kullanıcı silinsin mi?", "Kullanıcıyı sil",
                MessageBoxButtons.YesNo, MessageBoxIcon.Warning, MessageBoxDefaultButton.Button2);

            if (answer != DialogResult.Yes)
                return;

            var button = (Button)sender;
            button.Enabled = false;

            try
            {
                var result = await new UsersService().DeleteAsync(sessionToken, id);

                if (!result.success)
                {
                    MessageBox.Show(result.message ?? "Kullanıcı silinemedi.");
                    return;
                }

                btnUsers.PerformClick();
            }
            catch (Exception ex) when (
                ex is System.Net.Http.HttpRequestException ||
                ex is System.Threading.Tasks.TaskCanceledException ||
                ex is InvalidOperationException ||
                ex is ArgumentException)
            {
                MessageBox.Show("Silme sonucu doğrulanamadı. Tekrar denemeden önce listeyi yenile.");
            }
            finally
            {
                button.Enabled = true;
            }
        }


    }
}
