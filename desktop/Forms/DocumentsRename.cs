using System;
using System.Drawing;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace VYRON.Desktop
{
    internal sealed partial class DocumentsWorkspace
    {
        private async Task RenameDocument()
        {
            long id = SelectedDocumentId();

            string oldName = Convert.ToString(
                grid.SelectedRows[0].Cells["name"].Value);

            string name = AskFolderName(oldName);

            if (string.IsNullOrWhiteSpace(name) ||
                name == oldName) return;

            await repo.SendAsync(
                HttpMethod.Post,
                "documents/rename.php",
                new { id = id, name = name });

            await RefreshDocuments();

            MessageBox.Show(this,
                "Belge adı başarıyla değiştirildi.");
        }
    }
}
