<?PHP
require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 


$image_category_execute = db_execute_query("SELECT * from site_category where type='album' ORDER BY date_created DESC", 'select');
$results = mysql_fetch_assoc($image_category_execute);
$show_album = $results['id'];

if (isset($_POST['delete']))
{
	
	$pictures = $_POST['pictures'];

	foreach($pictures as $output)
	{
		db_execute_query("Delete from site_content 
		where content = '{$output}' ");
		unlink(THUMBNAIL_PIC_LOCATION . $output);
		unlink(NORMAL_PIC_LOCATION . $output);
	}
}
	
if (isset($_POST['move']))
{
	$pictures = $_POST['pictures'];
	$show_album = $_POST['albums'];

	foreach($pictures as $output)
	{
		db_execute_query("UPDATE site_content set 
		category_id = '{$show_album}'
		where content = '{$output}' ");
	}

}
if (isset($_POST['change_album']))
{
	$show_album = sanitize($_POST['switch_album']);

}

$produce_picture = db_execute_query("SELECT * from site_content where type='image' and category_id ='".$show_album."'", 'select');
$image_category_execute = db_execute_query("SELECT * from site_category where type='album' ORDER BY date_created DESC", 'select');

while($results = mysql_fetch_assoc($image_category_execute))
{
//	$album_name[] = $results['title'];
//	$album_index[]= $results['id'];

	$album_name[$results['id']] = $results['title'];
}
print_r ($album_name);
?>


<form name="form1" method="post" action="">
 <h1>Currently Viewing the "<?PHP 
 if (in_array($show_album, $album_name))
 {
	echo $album_name[$show_album];
 }
 else
 {
	 echo $results['title'];
 }
 ?>" Ablum</h1> 
<label>
Jump to the <select name="switch_album" id="select">

<?PHP

foreach($album_name as $output)
{
	echo '<option value="'.array_search($output,$album_name) .'">'. $output . '</option>';
}

?>
</select> album
</label><br/>
<label>
<input type="submit" name="change_album" id="button" value="Go">
</label>
<hr/>
<?PHP
$i=0;
while($results = mysql_fetch_assoc ($produce_picture))
{
$i++;
	echo "<img src ='" . THUMBNAIL_PIC_LOCATION . $results['content'] . "'/>";
	echo '<input type="checkbox" name="pictures['.$i.']" value="'.$results['content'].'">';

}

?>


<label>
  <h2>With the selected, perform the following action:</h2>
  <hr>
Transfer these pictures to this album: 
<select name="albums" id="albums">
  <?PHP
foreach($album_name as $output)
{
	echo '<option value="'.array_search($output,$album_name) .'">'. $output . '</option>';
}
?>
</select>
<input type="submit" name="move" id="button2" value="Move">
<div>Delete all selected pictures</label>
  <label> 
<input type="submit" name="delete" id="button2" value="Delete">
</label>
</div>


</form>

