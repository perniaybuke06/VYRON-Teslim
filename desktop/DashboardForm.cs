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

        private void DashboardForm_Load(object sender, EventArgs e)
        {

        }
        private readonly string sessionToken;

        public DashboardForm(string token) : this()
        {
            sessionToken = token;
        }

        private async void btnUsers_Click(object sender, EventArgs e)
        {
            if (string.IsNullOrWhiteSpace(sessionToken))
            {
                MessageBox.Show("Oturum anahtarı yok. Yeniden giriş yap.");
                return;
            }

            var button = (Button)sender;
            button.Enabled = false;

            try
            {
                var users = await new UsersRepository().ListAsync(sessionToken);

                if (dgvUsers.Columns.Count == 0)
                {
                    dgvUsers.Columns.Add("id", "ID");
                    dgvUsers.Columns.Add("username", "Kullanıcı Adı");
                    dgvUsers.Columns.Add("email", "E-posta");
                    dgvUsers.Columns.Add("status", "Durum");
                }

                dgvUsers.Rows.Clear();
                foreach (var user in users)
                    dgvUsers.Rows.Add(user.id, user.username, user.email, user.status);
            }
            catch (System.Net.Http.HttpRequestException)
            {
                MessageBox.Show("Kullanıcı listesi alınamadı. Apache'yi kontrol et.");
            }
            catch (System.Threading.Tasks.TaskCanceledException)
            {
                MessageBox.Show("Sunucu zamanında cevap vermedi.");
            }
            catch (InvalidOperationException ex)
            {
                MessageBox.Show(ex.Message);
            }
            catch (ArgumentException)
            {
                MessageBox.Show("PHP'nin yanıtı okunamadı.");
            }
            finally
            {
                button.Enabled = true;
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
