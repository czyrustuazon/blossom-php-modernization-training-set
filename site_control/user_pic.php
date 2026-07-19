<?PHP
require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
session_regenerate_id(true);
$album_name='';

if(true)
{
	db_connect('media');	


	if (isset($_POST['delete']))
	{
		$pictures = $_POST['pictures']; // This for every pictures[i] checkbox created (an array)
	
		// Deletes every picture selected using the checkbox
		foreach($pictures as $output)
		{
			//db_query("Delete from uploaded_media where file_name = '{$output}' and user_id='{$user_id}'");
			db_query("Delete 
			media_uploadedmedia.*, 
			media_comment.*, 
			media_commentvotes.*, 
			media_imageflags.*, 
			media_imagetags.*, 
			media_imagetemp.*, 
			media_imagevotes.*, 
			media_votehistory.*
			
			FROM 
			media_uploadedmedia, 
			media_comment, 
			media_commentvotes, 
			media_imageflags, 
			media_imagetags, 
			media_imagetemp, 
			media_imagevotes, 
			media_votehistory

			WHERE 
			media_uploadedmedia.file_name = media_comment.post_id_origin
			AND media_comment.id = media_commentvotes.comment_id
			AND media_uploadedmedia.file_name = media_imageflags.file_name
			AND media_uploadedmedia.file_name = media_imagetags.file_name
			AND media_uploadedmedia.file_name = media_imagetemp.file_name
			AND media_uploadedmedia.file_name = media_imagevotes.file_name
			AND media_uploadedmedia.file_name = '{$output}' and media_uploadedmedia.user_id='{$user_id}'");

			@unlink(THUMBNAIL_PIC_LOCATION . $output);
			@unlink(ADJUSTED_PIC_LOCATION . $output);			
			@unlink(NORMAL_PIC_LOCATION . $output);			
		}
		echo "Delete was a success";
	}
		
	

	// Pictures will be outputted based on $show_album's value
	$produce_picture = db_query("SELECT * from media_uploadedmedia");
	
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
</head>

<form name="form1" method="post" action="">

<?PHP
$i=0;
while($results = mysql_fetch_assoc ($produce_picture))
{
	$i++; // This is used to create an array out of he picture checkbox
	$picture = ROOT. THUMBNAIL_PIC_LOCATION . $results['file_name']. ".jpg"; // outputs the thumbnail
	$picture_name = $results['file_name']; // this is for the link below
	
	// This outputs the pictures
	echo "<a href='http://localhost/coreFramework/media/media_comments.php?pic={$picture_name}'><img src ='{$picture}' border='0'/></a>";
	echo '<input type="checkbox" name="pictures['.$i.']" value="'.$results['file_name'].'">';

}

}
else
{
	redirect_to ('../login.php');
}
?>
</select>
<div>Delete all selected pictures</label>
  <label> 
<input type="submit" name="delete" id="button2" value="Delete">
</label>
</div>


</form>



<body>
</body>
</html>

