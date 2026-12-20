using System;
using System.IO;
using System.Drawing;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace VYRON.Desktop
{
    internal sealed partial class DocumentsWorkspace
    {
        private async Task PreviewDocument()
        {
            long id = SelectedDocumentId();

            string name = Convert.ToString(
                grid.SelectedRows[0].Cells["name"].Value);

            string ext = Path.GetExtension(name).ToLowerInvariant();

            if (ext != ".png" && ext != ".jpg" && ext != ".jpeg")
            {
                MessageBox.Show(this,
                    "Şimdilik yalnızca fotoğraflar önizlenebilir.");
                return;
            }

            using (var request = DocumentRequest(
                HttpMethod.Get, "download.php?id=" + id))
            using (var response =
                await documentClient.SendAsync(request))
            {
                response.EnsureSuccessStatusCode();

                var type = response.Content.Headers.ContentType;

                if (type == null ||
                    type.MediaType != "application/octet-stream")
                    throw new InvalidOperationException(
                        "Geçersiz dosya yanıtı.");

                var bytes =
                    await response.Content.ReadAsByteArrayAsync();

                using (var stream = new MemoryStream(bytes))
                using (var image = Image.FromStream(stream))
                using (var dialog = new Form {
                    Text = "VYRON | " + name,
                    ClientSize = new Size(850, 650),
                    StartPosition = FormStartPosition.CenterParent,
                    BackColor = Color.FromArgb(30, 41, 59)
                })
                {
                    var picture = new PictureBox {
                        Dock = DockStyle.Fill,
                        SizeMode = PictureBoxSizeMode.Zoom,
                        Image = image
                    };

                    dialog.Controls.Add(picture);
                    dialog.ShowDialog(this);
                }
            }
        }
    }
}
