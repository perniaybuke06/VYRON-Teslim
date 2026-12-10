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
    public partial class Form1 : Form
    {
        public Form1()
        {
            InitializeComponent();
        }

        private void Form1_Load(object sender, EventArgs e)
        {

        }

        private void label3_Click(object sender, EventArgs e)
        {

        }

        private async void btnlogin_Click(object sender, EventArgs e)
        {
            string username = txtUsername.Text.Trim();
            string password = txtPassword.Text;

            if (username.Length == 0 || password.Length == 0)
            {
                MessageBox.Show("Kullanıcı adı ve şifreyi doldur.");
                return;
            }

            var button = (Button)sender;
            button.Enabled = false;

            try
            {
                var repository = new AuthRepository();
                var result = await repository.LoginAsync(username, password);

                if (!result.success)
                {
                    MessageBox.Show(result.message ?? "Giriş başarısız.");
                    return;
                }

                if (string.IsNullOrWhiteSpace(result.token))
                {
                    MessageBox.Show("Sunucu oturum bilgisi göndermedi.");
                    return;
                }

                txtPassword.Clear();
                using (var panel = new DashboardForm(result.token))
                {
                    Hide();
                    try
                    {
                        panel.ShowDialog();
                    }
                    finally
                    {
                        Show();
                    }
                }
            }
            catch (System.Net.Http.HttpRequestException)
            {
                MessageBox.Show("VYRON sunucusuna bağlanılamadı. Apache'yi kontrol et.");
            }
            catch (System.Threading.Tasks.TaskCanceledException)
            {
                MessageBox.Show("Sunucu zamanında cevap vermedi.");
            }
            catch (InvalidOperationException)
            {
                MessageBox.Show("PHP API'den geçerli bir yanıt alınamadı.");
            }
            catch (ArgumentException)
            {
                MessageBox.Show("PHP API'nin yanıtı okunamadı.");
            }
            finally
            {
                button.Enabled = true;
            }
        }
    }
}
