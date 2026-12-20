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
    public partial class AddUsersForm : Form
    {
        public AddUsersForm()
        {
            InitializeComponent();
        }
        private readonly string sessionToken;

        public AddUsersForm(string token) : this()
        {
            sessionToken = token;
        }
        private async void btnSaveUser_Click(object sender, EventArgs e)
        {
            string firstName = txtFirstName.Text.Trim();
            string lastName = txtLastName.Text.Trim();
            string username = txtNewUsername.Text.Trim();
            string email = txtEmail.Text.Trim();
            string password = txtNewPassword.Text;

            var result = await new UsersService().CreateAsync(
       sessionToken, firstName, lastName, username, email, password);
            if (firstName == "" || lastName == "" || username == "" ||
                email == "" || string.IsNullOrWhiteSpace(password))
            {
                MessageBox.Show("Tüm alanları doldur.");
                return;
            }

            var button = (Button)sender;
            button.Enabled = false;

            try
            {
               

                if (!result.success)
                {
                    MessageBox.Show(result.message ?? "Kayıt oluşturulamadı.");
                    return;
                }

                txtNewPassword.Clear();
                DialogResult = DialogResult.OK;
            }
            catch (System.Exception ex) when (
                ex is System.Net.Http.HttpRequestException ||
                ex is System.Threading.Tasks.TaskCanceledException ||
                ex is System.InvalidOperationException ||
                ex is System.ArgumentException)
            {
                MessageBox.Show("Kayıt yanıtı alınamadı. Tekrar denemeden önce listeyi kontrol et.");
            }
            finally
            {
                button.Enabled = true;
            }
        }
    }
}
