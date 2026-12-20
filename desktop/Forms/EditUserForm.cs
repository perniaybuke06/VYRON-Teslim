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
    public partial class EditUserForm : Form
    {
        public EditUserForm()
        {
            InitializeComponent();
        }
        private void EditUserForm_Load(object sender, EventArgs e)
        {
        }
        private readonly string sessionToken;
        private readonly int userId;

        public EditUserForm(string token, UserDetail user) : this()
        {
            sessionToken = token;
            userId = user.id;
            txtFirstName.Text = user.first_name;
            txtLastName.Text = user.last_name;
            txtUsername.Text = user.username;
            txtEmail.Text = user.email;
            chkActive.Checked = user.status == 1;
        }


        private void textBox3_TextChanged(object sender, EventArgs e)
        {

        }

        private async void btnSaveEdit_Click(object sender, EventArgs e)
        {
         
            var user = new UserDetail
            {
                id = userId,
                first_name = txtFirstName.Text.Trim(),
                last_name = txtLastName.Text.Trim(),
                username = txtUsername.Text.Trim(),
                email = txtEmail.Text.Trim(),
                status = chkActive.Checked ? 1 : 0
            };

           

            var button = (Button)sender;
            button.Enabled = false;

            try
            {
                var result = await new UsersService().UpdateAsync(sessionToken, user);

                if (!result.success)
                {
                    MessageBox.Show(result.message ?? "Değişiklikler kaydedilmedi.");
                    return;
                }

                DialogResult = DialogResult.OK;
            }
            catch (System.Exception ex) when (
                ex is System.Net.Http.HttpRequestException ||
                ex is System.Threading.Tasks.TaskCanceledException ||
                ex is System.InvalidOperationException ||
                ex is System.ArgumentException)
            {
                MessageBox.Show("Güncelleme yanıtı alınamadı. Tekrar denemeden önce listeyi kontrol et.");
            }
            finally
            {
                button.Enabled = true;
            }
        }
    }
}